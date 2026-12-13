    <div class="fb-v-stats fb-v-stats-v18">
        @foreach ([['label' => 'Antrean Verifikasi', 'value' => $pendingReadyCount, 'class' => 'pending', 'description' => 'Perlu diperiksa admin'], ['label' => 'Menunggu Perbaikan', 'value' => $openRevisionCount, 'class' => 'revision', 'description' => 'Batas perbaikan: ' . $revisionDeadlineDays . ' hari kalender'], ['label' => 'Laporan Terverifikasi', 'value' => $verified, 'class' => 'approved', 'description' => 'Berstatus disetujui']] as $stat)
            <div class="fb-v-stat {{ $stat['class'] }}">
                <span>{{ $stat['label'] }}</span><strong>{{ number_format($stat['value'], 0, ',', '.') }}</strong><small>{{ $stat['description'] }}</small>
            </div>
        @endforeach
    </div>
    <section class="fb-panel fb-v-panel {{ $revisionMode === 'history' ? 'fb-v-panel--revision' : '' }}">
        <div class="fb-panel-head">
            <div>
                <h2>{{ $revisionMode === 'history' ? 'Menunggu Perbaikan' : 'Antrean Verifikasi' }}</h2>
                <p>{{ $revisionMode === 'history' ? 'Laporan yang masih memiliki kesempatan perbaikan. Durasi mengikuti pengaturan admin: ' . $revisionDeadlineDays . ' hari kalender sejak penolakan.' : 'Laporan yang perlu diperiksa, diurutkan dari yang paling lama.' }}
                </p>
            </div>
        </div>
        <nav class="fb-v-tabs" aria-label="Jenis antrean verifikasi">
            <a class="{{ $revisionMode === 'ready' ? 'active' : '' }}"
                href="{{ route('admin.reports.verification', array_filter(['search' => request('search'), 'type' => request('type')])) }}"
                @if ($revisionMode === 'ready') aria-current="page" @endif>Antrean Verifikasi</a>
            <a class="{{ $revisionMode === 'history' ? 'active' : '' }}"
                href="{{ route('admin.reports.verification', array_merge(array_filter(['search' => request('search'), 'type' => request('type')]), ['revision' => 'history'])) }}"
                @if ($revisionMode === 'history') aria-current="page" @endif>Menunggu Perbaikan</a>
        </nav>
        <form class="fb-v-filters fb-v25-filters fb-v30-filters fb-report-filter" method="GET"
            action="{{ route('admin.reports.verification') }}" role="search">
            <label class="fb-v30-search">
                <span class="sr-only">Cari barang, pelapor, lokasi, atau ID laporan</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                    aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path d="m16 16 5 5" />
                </svg>
                <input name="search" type="search" maxlength="100" value="{{ request('search') }}"
                    placeholder="Cari barang, pelapor, lokasi, atau ID..." spellcheck="false" autocorrect="off" autocapitalize="off">
            </label>
            <label class="fb-v30-field"><span>Jenis Barang</span>
                <select name="type">
                    <option value="">Semua Jenis Barang</option>
                    <option value="lost" @selected(request('type') === 'lost')>Barang Hilang</option>
                    <option value="found" @selected(request('type') === 'found')>Barang Ditemukan</option>
                </select>
            </label>
            @if ($revisionMode === 'history')
                <input type="hidden" name="revision" value="history">
            @endif
            <button type="submit" class="fb-v30-apply"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.9" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 5h16l-6.5 7.5V19l-3 1v-7.5L4 5Z" />
                </svg><span>Terapkan</span></button>
            <a class="fb-v-reset fb-v30-reset"
                href="{{ route('admin.reports.verification', $revisionMode === 'history' ? ['revision' => 'history'] : []) }}"><svg
                    viewBox="0 0 24 24" width="20" height="20" fill="none" aria-hidden="true">
                    <path d="M4 8.5H13.5C17.5 8.5 20 11 20 14.5C20 18 17.5 20 14 20H10"
                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M4.2 8.5L10 3.5V13.5L4.2 8.5Z" fill="currentColor" />
                </svg><span>Atur Ulang</span></a>
        </form>
        <aside class="fb-v26-flow" aria-label="Panduan alur verifikasi">
            <span class="fb-v26-flow-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="19" height="19"
                    fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 10.5v5M12 7.4h.01" />
                </svg></span>
            <div class="fb-v26-flow-copy"><strong>Alur pemeriksaan laporan</strong>
                <p>Laporan yang disetujui masuk ke Laporan Barang. Laporan yang dikembalikan untuk revisi ada di tab Menunggu Perbaikan.</p>
            </div>
            <a class="fb-v26-flow-link" href="{{ route('admin.items.index') }}"
                aria-label="Buka pusat Laporan Barang">Buka Laporan Barang <span aria-hidden="true">→</span></a>
        </aside>
        <div class="fb-table-scroll fb-v25-table-wrap">
            <table class="fb-user-table fb-v-table fb-v25-table">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th>Jenis</th>
                        <th>Pelapor</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        @if ($revisionMode === 'history')
                            <th>Batas Perbaikan</th>
                            <th>Sisa Waktu</th>
                        @endif
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        <tr class="fb-v25-row">
                            <td data-label="Barang">
                                <div class="fb-v25-item">
                                    @if ($item->photo_path)
                                        <img class="fb-v25-thumb"
                                            src="{{ '/storage/' . ltrim($item->photo_path, '/') }}?v={{ $item->updated_at?->timestamp ?? $item->created_at?->timestamp ?? 0 }}"
                                            alt="Foto barang {{ $item->title }}" loading="lazy" decoding="async"
                                            data-image-fallback="hidden">
                                        <span class="fb-v25-thumb-empty fb-refactor fb-initially-hidden" hidden
                                            aria-label="Foto tidak tersedia"><svg viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <rect x="3" y="4" width="18" height="16" rx="2" />
                                                <circle cx="8" cy="9" r="1.5" />
                                                <path d="m4 17 5-5 4 4 3-3 4 4" />
                                            </svg></span>
                                    @else
                                        <span class="fb-v25-thumb-empty" aria-label="Foto belum tersedia; pelapor tidak melampirkan foto"><svg
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="1.7" aria-hidden="true">
                                                <rect x="3" y="4" width="18" height="16" rx="2" />
                                                <circle cx="8" cy="9" r="1.5" />
                                                <path d="m4 17 5-5 4 4 3-3 4 4" />
                                            </svg></span>
                                    @endif
                                    <div class="fb-v25-item-copy">
                                        <strong>{{ $item->title }}</strong><span class="fb-v25-mobile-type fb-v25-type {{ $item->type === 'lost' ? 'is-lost' : 'is-found' }}">{{ $item->type === 'lost' ? 'Hilang' : 'Ditemukan' }}</span><small>{{ \App\Support\WorkflowStatus::code($item->id) }}</small>
                                        @if ($revisionMode !== 'history')
                                            <span class="fb-v25-date">{{ $item->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H:i') }} WIB</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td data-label="Jenis"><span
                                    class="fb-v25-type {{ $item->type === 'lost' ? 'is-lost' : 'is-found' }}">{{ $item->type === 'lost' ? 'Hilang' : 'Ditemukan' }}</span>
                            </td>
                            <td data-label="Pelapor"><span
                                    class="fb-v25-detail-text">{{ $item->reporter?->name ?? '—' }}</span></td>
                            <td data-label="Lokasi"><span class="fb-v25-detail-text">{{ $item->location ?: '—' }}</span>
                            </td>
                            <td data-label="Status"><span
                                    class="fb-v-status {{ $revisionMode === 'history' ? 'status-revision' : 'status-pending' }}">{{ $revisionMode === 'history' ? 'Perlu Revisi' : ($item->resubmitted ? 'Pemeriksaan Ulang' : 'Menunggu Verifikasi') }}</span>
                            </td>
                            @if ($revisionMode === 'history')
                                @php
                                    $revisionDeadline = \App\Support\RevisionDeadline::forItem($item);
                                    $remainingSeconds = \App\Support\RevisionDeadline::remainingSeconds($revisionDeadline);
                                    $remainingDays = intdiv($remainingSeconds, 86400);
                                    $remainingHours = intdiv($remainingSeconds % 86400, 3600);
                                    $remainingMinutes = intdiv($remainingSeconds % 3600, 60);
                                    $remainingLabel = $remainingDays > 0
                                        ? $remainingDays . ' hari' . ($remainingHours > 0 ? ' ' . $remainingHours . ' jam' : '') . ' lagi'
                                        : ($remainingHours > 0
                                            ? $remainingHours . ' jam' . ($remainingMinutes > 0 ? ' ' . $remainingMinutes . ' menit' : '') . ' lagi'
                                            : ($remainingMinutes > 0 ? $remainingMinutes . ' menit lagi' : 'Kurang dari 1 menit'));
                                @endphp
                                <td data-label="Batas Perbaikan"><span class="fb-revision-deadline">{{ $revisionDeadline?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H:i') ?? 'Belum ditentukan' }}{{ $revisionDeadline ? ' WIB' : '' }}</span></td>
                                <td data-label="Sisa Waktu">
                                    <span class="fb-revision-countdown {{ $remainingSeconds <= 86400 ? 'is-urgent' : '' }}"
                                        @if ($revisionDeadline) data-fb-revision-countdown data-deadline="{{ $revisionDeadline->timestamp }}" @endif>
                                        {{ $revisionDeadline ? ($remainingSeconds > 0 ? $remainingLabel : 'Kedaluwarsa') : 'Belum ditentukan' }}
                                    </span>
                                </td>
                            @endif
                            <td data-label="Aksi">@include('admin.partials.detail-action', ['detailUrl' => route('admin.reports.verification.show', array_merge(request()->only(['search', 'type', 'page']), ['item' => $item, 'from' => $revisionMode === 'history' ? 'history' : 'queue']))])
                            </td>
                        </tr>
                    @empty<tr class="fb-empty-row">
                            <td colspan="{{ $revisionMode === 'history' ? 8 : 6 }}" class="fb-empty">
                                <div class="fb-empty-state fb-report-empty">
                                    @if ($items->total() > 0)
                                        <strong>Halaman ini tidak berisi laporan</strong>
                                        <p>Kembali ke halaman pertama untuk melihat hasil.</p>
                                        <a class="fb-v-reset" href="{{ $items->url(1) }}">Halaman Pertama</a>
                                    @elseif (request()->filled('search') || request()->filled('type'))
                                        <strong>Tidak ada laporan yang cocok dengan filter ini</strong>
                                        <p>Ubah kata kunci atau jenis barang.</p>
                                        <a class="fb-v-reset" href="{{ route('admin.reports.verification', $revisionMode === 'history' ? ['revision' => 'history'] : []) }}">Atur Ulang Filter</a>
                                    @else
                                        <strong>{{ $revisionMode === 'history' ? 'Tidak ada laporan yang menunggu perbaikan' : 'Tidak ada laporan yang menunggu verifikasi.' }}</strong>
                                        @if ($revisionMode === 'history')<p>Laporan yang tidak diperbaiki sampai batas waktu yang tercantum akan dihapus permanen dari sistem. Perubahan durasi di Pengaturan diterapkan pada laporan yang masih aktif.</p>@endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('shared.pagination', [
            'paginator' => $items,
            'wrapperClass' => 'fb-v-pagination',
            'itemLabel' => 'laporan',
        ])
    </section>
