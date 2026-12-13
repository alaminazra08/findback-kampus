
(() => {
    "use strict";

    // Navigasi cepat untuk halaman pengguna yang memakai layout kampus.
    const config = document.getElementById("fb-fast-navigation");
    if (!config) return;

    // Simpan halaman yang telah dimuat selama 15 detik.
    const memory = new Map();
    const pending = new Map();
    const requestControllers = new Map();
    const lifetime = 15000;
    const paginationSelector = '[data-fb-pagination], .fb-pagination, .pagination, [aria-label*="Navigasi halaman"]';

    function isPaginationLink(link) {
        return !!link?.closest?.(paginationSelector) ||
            link?.rel === 'prev' || link?.rel === 'next' ||
            link?.matches?.('[aria-label^="Halaman "]');
    }

    function cancelStaleRequests(keepKey) {
        for (const [key, controller] of requestControllers) {
            if (key !== keepKey) {
                controller.abort();
                requestControllers.delete(key);
                pending.delete(key);
            }
        }
    }

    // Native scroll restoration can otherwise reapply an old offset after
    // an in-place page swap and make the new page appear to jump.
    if ("scrollRestoration" in history) {
        history.scrollRestoration = "manual";
    }

    let navigationId = 0;
    const pageKey = (url) => url.pathname + url.search;
    let activeKey = location.pathname + location.search;

    // Hanya tangani halaman GET internal. Area admin, autentikasi,
    // file statis, API, dan endpoint sistem tetap memakai navigasi normal.
    function allowed(url) {
        try {
            const target = new URL(url, location.href);

            const blocked = [
                "/admin", "/login", "/register", "/logout",
                "/email", "/storage", "/build", "/api",
                "/sanctum", "/livewire", "/up", "/chat"
            ];

            if (
                target.origin !== location.origin ||
                blocked.some((prefix) =>
                    target.pathname === prefix ||
                    target.pathname.startsWith(prefix + "/")
                ) ||
                (target.hash &&
                    target.pathname === location.pathname &&
                    target.search === location.search)
            ) {
                return null;
            }

            return target;
        } catch {
            return null;
        }
    }

    // Ambil halaman dari cache atau server.
    async function getPage(url) {
        const target = allowed(url);

        if (!target) {
            throw new Error("Halaman tidak tersedia");
        }

        const key = pageKey(target);
        const saved = memory.get(key);

        if (saved && Date.now() - saved.time < lifetime) {
            return saved.doc;
        }

        if (pending.has(key)) {
            return pending.get(key);
        }

        const controller = new AbortController();
        requestControllers.set(key, controller);

        const task = (async () => {
            const response = await fetch(target.href, {
                credentials: "same-origin",
                headers: {
                    Accept: "text/html"
                },
                cache: "no-store",
                signal: controller.signal
            });

            if (!response.ok || !allowed(response.url)) {
                throw new Error("Respons navigasi tidak valid");
            }

            const markup = await response.text();

            const doc = new DOMParser().parseFromString(
                markup,
                "text/html"
            );

            if (
                !doc.querySelector("main.cu-main") ||
                !doc.querySelector("#cu-nav")
            ) {
                throw new Error("Struktur halaman tidak cocok");
            }

            memory.set(key, {
                doc,
                time: Date.now()
            });

            return doc;
        })();

        pending.set(key, task);

        try {
            return await task;
        } finally {
            if (pending.get(key) === task) pending.delete(key);
            if (requestControllers.get(key) === controller) requestControllers.delete(key);
        }
    }

    // Sinkronkan stylesheet khusus halaman sebelum konten ditampilkan.
    // Stylesheet halaman lama dilepas setelah stylesheet tujuan siap agar
    // aturan CSS tidak menumpuk dan saling menimpa antarhalaman.
    async function prepareStyles(doc) {
        // CSS khusus halaman dapat berada di <head> atau di dalam <main>.
        // Kumpulkan keduanya dan pastikan seluruh stylesheet siap sebelum
        // konten baru ditukar, agar tidak terjadi flash/reflow setelah tampil.
        const routeLinks = [
            ...doc.querySelectorAll(
                'head link[rel="stylesheet"][data-fb-route-style], main.cu-main link[rel="stylesheet"]'
            )
        ];
        const wanted = new Set(
            routeLinks.map((link) => new URL(link.href, location.href).href)
        );

        await Promise.all(routeLinks.map((link) => new Promise((resolve) => {
            const href = new URL(link.href, location.href).href;

            // Jika CSS sudah ada di head, tidak perlu dimuat ulang.
            let existing = [...document.head.querySelectorAll('link[rel="stylesheet"]')]
                .find((item) => new URL(item.href, location.href).href === href);

            if (existing) {
                resolve();
                return;
            }

            // CSS dari main halaman lama mungkin sudah aktif. Pindahkan ke
            // head agar tidak ikut terhapus saat main diganti.
            existing = [...document.querySelectorAll('link[rel="stylesheet"]')]
                .find((item) => new URL(item.href, location.href).href === href);

            if (existing) {
                existing.dataset.fbRouteStyle = "true";
                document.head.appendChild(existing);
                resolve();
                return;
            }

            const style = document.createElement("link");
            style.rel = "stylesheet";
            style.href = href;
            style.dataset.fbRouteStyle = "true";

            for (const attr of ["media", "integrity", "crossorigin", "referrerpolicy"]) {
                if (link.hasAttribute(attr)) style.setAttribute(attr, link.getAttribute(attr));
            }

            let settled = false;
            const finish = () => {
                if (settled) return;
                settled = true;
                resolve();
            };

            style.addEventListener("load", finish, { once: true });
            style.addEventListener("error", finish, { once: true });
            // Jangan biarkan navigasi terkunci bila ada stylesheet gagal.
            window.setTimeout(finish, 5000);
            document.head.appendChild(style);
        })));

        // Hapus CSS route lama hanya setelah seluruh CSS tujuan siap.
        document.head.querySelectorAll('link[rel="stylesheet"][data-fb-route-style]')
            .forEach((link) => {
                const href = new URL(link.href, location.href).href;
                if (!wanted.has(href)) link.remove();
            });
    }

    // Perbarui status aktif pada navbar.
    function refreshNavigation(doc) {
        const currentNav = document.querySelector("#cu-nav");
        const nextNav = doc.querySelector("#cu-nav");

        if (!currentNav || !nextNav) return;

        const mobileNav = document.querySelector(".cu-mobile-nav");
        const nextMobileNav = doc.querySelector(".cu-mobile-nav");

        if (mobileNav && nextMobileNav) {
            for (const tab of mobileNav.querySelectorAll("[data-cu-tab]")) {
                const nextTab = nextMobileNav.querySelector(`[data-cu-tab="${tab.dataset.cuTab}"]`);
                const current = nextTab?.getAttribute("aria-current");
                if (current) tab.setAttribute("aria-current", current);
                else tab.removeAttribute("aria-current");

                const expanded = nextTab?.getAttribute("aria-expanded");
                if (expanded !== null && expanded !== undefined) {
                    tab.setAttribute("aria-expanded", expanded);
                } else {
                    tab.removeAttribute("aria-expanded");
                }
            }
        }

        const oldAnchors = [
            ...currentNav.querySelectorAll("a[href]")
        ];

        const newAnchors = [
            ...nextNav.querySelectorAll("a[href]")
        ];

        oldAnchors.forEach((oldLink) => {
            const newer = newAnchors.find(
                (link) => link.href === oldLink.href
            );

            oldLink.classList.toggle(
                "active",
                !!newer?.classList.contains("active")
            );

            if (newer?.hasAttribute("aria-current")) {
                oldLink.setAttribute(
                    "aria-current",
                    newer.getAttribute("aria-current")
                );
            } else {
                oldLink.removeAttribute("aria-current");
            }
        });

        const summary = currentNav.querySelector(
            ".cu-report-dropdown summary"
        );

        const incoming = nextNav.querySelector(
            ".cu-report-dropdown summary"
        );

        if (summary && incoming) {
            summary.classList.toggle(
                "active",
                incoming.classList.contains("active")
            );

            const currentLabel = summary.querySelector("span");
            const nextLabel = incoming.querySelector("span");

            if (currentLabel && nextLabel) {
                currentLabel.textContent = nextLabel.textContent;
            }
        }

        // Tutup menu setelah pindah halaman.
        currentNav.querySelectorAll("details[open]").forEach(
            (item) => {
                item.open = false;
            }
        );

        currentNav.classList.remove("open");

        const menu = document.getElementById("cu-menu");

        if (menu) {
            menu.setAttribute("aria-expanded", "false");
            menu.textContent = "☰";
        }
    }

    // Jalankan script yang terdapat dalam konten baru.
    function runContentScripts(main) {
        // Jalankan ulang script inline milik halaman yang baru ditampilkan.
        main.querySelectorAll("script:not([src])").forEach((oldScript) => {
            const script = document.createElement("script");
            for (const attribute of oldScript.attributes) {
                script.setAttribute(attribute.name, attribute.value);
            }
            script.textContent = oldScript.textContent;
            oldScript.replaceWith(script);
        });

        // Script eksternal yang berada di dalam konten (mis. pencarian dashboard)
        // harus dijalankan kembali setelah elemen main diganti.
        main.querySelectorAll("script[src]").forEach((oldScript) => {
            const script = document.createElement("script");
            for (const attribute of oldScript.attributes) {
                if (attribute.name !== "defer") {
                    script.setAttribute(attribute.name, attribute.value);
                }
            }
            script.async = false;
            oldScript.replaceWith(script);
        });

        if (
            main.querySelector("[data-custom-select]") &&
            typeof window.fbInitActivityFilters === "function"
        ) {
            window.fbInitActivityFilters();
        } else if (window.fbActivityFilterController) {
            window.fbActivityFilterController.abort();
        }
    }

    // Ganti konten tanpa memuat ulang seluruh halaman.
    // Pagination mempertahankan posisi viewport; perpindahan menu tetap mulai dari atas.
    async function changePage(url, push = true, restorePosition = null, preserveViewport = false) {
        const target = allowed(url);

        if (!target) {
            location.assign(url);
            return;
        }

        if (pageKey(target) === activeKey) return;

        const id = ++navigationId;
        const targetKey = pageKey(target);
        cancelStaleRequests(targetKey);

        const currentUrl = new URL(location.href);
        const currentMainBefore = document.querySelector("main.cu-main");
        const samePath = target.pathname === currentUrl.pathname;
        const pageQueryChanged = samePath &&
            (target.searchParams.has("page") || currentUrl.searchParams.has("page")) &&
            target.searchParams.get("page") !== currentUrl.searchParams.get("page");
        const keepViewport = preserveViewport || pageQueryChanged;
        const beforeScroll = {
            top: window.scrollY,
            left: window.scrollX
        };
        const currentPager = keepViewport
            ? currentMainBefore?.querySelector(paginationSelector)
            : null;
        const pagerTop = currentPager?.getBoundingClientRect().top;

        // Simpan posisi entry lama agar Back/Forward dapat mengembalikan viewport.
        if (push) {
            history.replaceState({
                ...(history.state || {}),
                fbScrollY: beforeScroll.top,
                fbScrollX: beforeScroll.left
            }, "");
        }

        try {
            const doc = await getPage(target.href);
            if (id !== navigationId) return;

            // Bersihkan overlay yang dipindahkan ke body sebelum stylesheet
            // route lama dilepas. Tanpa ini, modal chat menjadi elemen yatim
            // dan muncul di bawah footer setelah navigasi cepat.
            document.dispatchEvent(new Event("fb:beforepagechange"));

            await prepareStyles(doc);
            if (id !== navigationId) return;

            const currentMain = document.querySelector("main.cu-main");
            const nextMain = doc.querySelector("main.cu-main");

            if (!currentMain || !nextMain) {
                throw new Error("Konten tidak tersedia");
            }

            const replacement = document.importNode(nextMain, true);
            currentMain.replaceWith(replacement);

            // Samakan seluruh kelas body dengan respons server. Ini penting karena
            // tiap halaman dapat memiliki modifier layout yang berbeda.
            document.body.className = doc.body.className;

            // Tutup overlay/menu yang mungkin terbuka pada halaman sebelumnya.
            document.querySelectorAll(".cu-header details[open]").forEach((item) => {
                item.open = false;
            });
            const reportDialog = document.getElementById("cu-mobile-report");
            if (reportDialog?.open) reportDialog.close();
            const reportButton = document.getElementById("cu-mobile-report-open");
            reportButton?.setAttribute("aria-expanded", "false");

            document.title = doc.title;
            refreshNavigation(doc);

            if (push) {
                history.pushState(
                    { fbFast: true, fbScrollY: 0, fbScrollX: 0 },
                    "",
                    target.href
                );
            }

            activeKey = targetKey;

            // Kartu yang langsung terlihat dimuat segera; gambar berikutnya
            // tetap lazy agar perpindahan halaman tidak membebani jaringan.
            replacement.querySelectorAll(".cu-item-photo img").forEach((img, index) => {
                img.decoding = "async";
                if (index < 2) {
                    img.loading = "eager";
                    img.fetchPriority = "high";
                } else {
                    img.loading = "lazy";
                }
            });

            runContentScripts(replacement);

            // Pulihkan scroll setelah DOM diganti. Untuk pagination, jaga posisi
            // kontrol pagination tetap pada koordinat layar yang sama.
            let nextScroll = restorePosition;
            if (!nextScroll && keepViewport) {
                const nextPager = replacement.querySelector(paginationSelector);
                const nextPagerTop = nextPager?.getBoundingClientRect().top;
                const top = Number.isFinite(pagerTop) && Number.isFinite(nextPagerTop)
                    ? beforeScroll.top + nextPagerTop - pagerTop
                    : beforeScroll.top;
                nextScroll = { top, left: beforeScroll.left };
            }
            if (!nextScroll) nextScroll = { top: 0, left: 0 };

            window.scrollTo({
                top: Math.max(0, Number(nextScroll.top) || 0),
                left: Math.max(0, Number(nextScroll.left) || 0),
                behavior: "instant"
            });

            document.dispatchEvent(new Event("fb:pagechange"));
        } catch (error) {
            // Navigasi yang sudah digantikan oleh klik terbaru tidak boleh
            // mengalihkan browser ke halaman lama.
            if (id !== navigationId || error?.name === "AbortError") return;
            location.assign(target.href);
        }
    }

    // Tangani klik pada empat halaman.
    document.addEventListener("click", (event) => {
        const link = event.target.closest?.("a[href]");

        if (
            !link ||
            event.defaultPrevented ||
            event.button !== 0 ||
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey ||
            event.altKey ||
            (link.target && link.target !== "_self") ||
            link.hasAttribute("download")
        ) {
            return;
        }

        const target = allowed(link.href);

        if (!target) return;

        event.preventDefault();
        changePage(target.href, true, null, isPaginationLink(link));
    });

    // Persiapkan halaman ketika kursor mendekati tautan.
    document.addEventListener("pointerover", (event) => {
        const link = event.target.closest?.("a[href]");
        if (!link || isPaginationLink(link)) return;
        const target = allowed(link.href);

        if (target && pageKey(target) !== activeKey) {
            getPage(target.href).catch(() => {});
        }
    }, { passive: true });

    // Persiapkan halaman untuk navigasi keyboard.
    document.addEventListener("focusin", (event) => {
        const link = event.target.closest?.("a[href]");
        if (!link || isPaginationLink(link)) return;
        const target = allowed(link.href);

        if (target && pageKey(target) !== activeKey) {
            getPage(target.href).catch(() => {});
        }
    });

    // Mendukung tombol Back dan Forward browser.
    window.addEventListener("popstate", (event) => {
        const target = allowed(location.href);

        if (target) {
            const saved = event.state || {};
            changePage(target.href, false, {
                top: Number(saved.fbScrollY) || 0,
                left: Number(saved.fbScrollX) || 0
            }, false);
        } else {
            location.reload();
        }
    });

})();
