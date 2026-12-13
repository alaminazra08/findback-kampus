<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\{ItemClaim, LostFoundItem};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class CampusController extends Controller
{
    /**
     * Menampilkan detail laporan milik pengguna.
     */
    public function report(Request $request, LostFoundItem $report)
    {
        abort_unless(
            (int) $report->user_id === (int) $request->user()->id,
            404
        );
        abort_if(
            $report->status === 'rejected' && $report->revision_expires_at && now()->greaterThan($report->revision_expires_at),
            404,
            'Masa perbaikan laporan telah berakhir.'
        );

        $report->load(['revisions', 'reviewer', 'reporter']);

        $history = \App\Support\ReportAudit::history($report);

        return view('user.reports.show', compact('report', 'history'));
    }

    /**
     * Pemilik laporan mengonfirmasi barang hilang telah diterima kembali.
     * Konfirmasi otomatis menyelesaikan laporan tanpa pemeriksaan admin.
     */
    public function confirmReportResolved(Request $request, LostFoundItem $report)
    {
        abort_unless((int) $report->user_id === (int) $request->user()->id, 404);
        abort_unless($report->type === 'lost', 404);
        abort_unless($report->status === 'verified', 409, 'Laporan ini tidak dapat dikonfirmasi selesai.');

        $data = $request->validate([
            'resolution_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'resolution_description' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'resolution_photo.required' => 'Foto barang yang sudah diterima wajib diunggah.',
            'resolution_photo.image' => 'File bukti harus berupa gambar.',
            'resolution_photo.mimes' => 'Gunakan foto JPG, PNG, atau WebP.',
            'resolution_photo.max' => 'Ukuran foto maksimal 5 MB.',
            'resolution_description.required' => 'Keterangan penerimaan barang wajib diisi.',
            'resolution_description.min' => 'Keterangan minimal 10 karakter.',
        ]);

        $path = $request->file('resolution_photo')->store('reports/resolutions', 'public');
        if (!$path) {
            throw ValidationException::withMessages([
                'resolution_photo' => 'Foto bukti gagal disimpan. Silakan coba kembali.',
            ]);
        }

        try {
            DB::transaction(function () use ($request, $report, $data, $path): void {
                $locked = LostFoundItem::query()->lockForUpdate()->findOrFail($report->id);

                abort_unless((int) $locked->user_id === (int) $request->user()->id, 404);
                if ($locked->type !== 'lost' || $locked->status !== 'verified') {
                    throw ValidationException::withMessages([
                        'resolution_photo' => 'Laporan sudah diproses atau tidak memenuhi syarat untuk diselesaikan.',
                    ]);
                }

                $locked->status = 'returned';
                $locked->resolution_photo_path = $path;
                $locked->resolution_description = trim($data['resolution_description']);
                $locked->resolution_confirmed_at = now();
                $locked->save();

                \App\Support\ReportAudit::record(
                    $locked,
                    $request->user(),
                    'returned',
                    $locked->resolution_description,
                );
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        return redirect()
            ->route('user.reports.show', $report)
            ->with('success', 'Terima kasih! Laporan berhasil diselesaikan dan bukti penerimaan tersimpan.');
    }

    /**
     * Memeriksa kelayakan barang untuk diklaim.
     */
    private function eligible(Request $request, LostFoundItem $item): void
    {
        abort_unless(
            $item->type === 'found' &&
            $item->status === 'verified' &&
            (int) $item->user_id !== (int) $request->user()->id,
            404
        );
    }

    /**
     * Menampilkan halaman pengajuan klaim.
     */
    public function claim(Request $request, LostFoundItem $item)
    {
        $this->eligible($request, $item);

        if (
            ItemClaim::where('lost_found_item_id', $item->id)
                ->where('user_id', $request->user()->id)
                ->whereIn('status', ['pending', 'approved', 'returned'])
                ->exists()
        ) {
            return redirect()
                ->route('user.claims.index')
                ->with('success', 'Klaim untuk barang ini sudah tercatat.');
        }

        return view('user.claims.create', compact('item'));
    }

    /**
     * Menyimpan pengajuan klaim barang.
     */
    public function storeClaim(Request $request, LostFoundItem $item)
    {
        $this->eligible($request, $item);

        $data = $request->validate([
            'proof_description' => 'required|string|min:10|max:3000',
            'proof_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $path = null;

        try {
            DB::transaction(function () use ($request, $item, $data, &$path) {

                $locked = LostFoundItem::whereKey($item->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->eligible($request, $locked);

                if (
                    ItemClaim::where('lost_found_item_id', $item->id)
                        ->where('user_id', $request->user()->id)
                        ->whereIn('status', ['pending', 'approved', 'returned'])
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'proof_description' =>
                            'Klaim untuk barang ini sudah ada. Periksa Aktivitas Saya.',
                    ]);
                }

                if (
                    ItemClaim::where('lost_found_item_id', $item->id)
                        ->whereIn('status', ['approved', 'returned'])
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'proof_description' =>
                            'Barang sudah dalam proses penyerahan kepada pemiliknya.',
                    ]);
                }

                if ($request->hasFile('proof_photo')) {
                    $path = $request->file('proof_photo')
                        ->store('claims/proofs', 'public');
                }

                ItemClaim::create([
                    'user_id' => $request->user()->id,
                    'lost_found_item_id' => $item->id,
                    'proof_description' => $data['proof_description'],
                    'proof_photo_path' => $path,
                    'status' => 'pending',
                ]);
            });

        } catch (\Throwable $e) {

            if ($path) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }

        return redirect()
            ->route('user.claims.index')
            ->with(
                'success',
                'Klaim berhasil diajukan. Chat tersedia setelah klaim disetujui admin.'
            );
    }

    /**
     * Menampilkan halaman notifikasi pengguna.
     */
    public function notifications(Request $request)
    {
        $user = $request->user();

        // Filter notifikasi dilakukan di database agar jumlah dan pagination
        // selalu mengikuti tab yang sedang dipilih (bukan hanya 10 item halaman aktif).
        $filter = $request->query('filter', 'all');
        if (! in_array($filter, ['all', 'unread'], true)) {
            $filter = 'all';
        }

        $notificationQuery = $user->notifications();
        if ($filter === 'unread') {
            $notificationQuery->whereNull('read_at');
        }

        $notifications = $notificationQuery
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('user.notifications.index', compact('notifications', 'filter'));
    }

    /**
     * Membuka notifikasi, otomatis menandainya sudah dibaca,
     * lalu mengarahkan pengguna ke halaman aktivitas terkait.
     */
    public function notificationFeed(Request $request)
    {
        $user = $request->user();
        $recentUnread = $user->unreadNotifications()
            ->latest('created_at')
            ->limit(30)
            ->get();

        return response()->json([
            'count' => $user->unreadNotifications()->count(),
            'notifications' => $recentUnread->map(function ($notification): array {
                $data = $notification->data ?? [];

                return [
                    'id' => (string) $notification->id,
                    'title' => \App\Support\WorkflowStatus::notificationText(
                        $data['title'] ?? 'Pemberitahuan FindBack',
                    ),
                    'message' => \App\Support\WorkflowStatus::notificationText(
                        $data['message'] ?? 'Ada pembaruan baru pada aktivitasmu.',
                    ),
                    'category' => (string) ($data['category'] ?? 'activity'),
                    'status' => (string) ($data['status'] ?? $data['status_key'] ?? ''),
                    'url' => route('user.notifications.open', $notification->id),
                ];
            })->values(),
            'html' => view('user.components.notification-preview-list', ['navUser' => $user])->render(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function openNotification(Request $request, string $id)
    {
        $notification = $request->user()
            ->notifications()
            ->whereKey($id)
            ->firstOrFail();

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        $data = $notification->data ?? [];
        $matchAction = $data['match_action'] ?? null;
        if (($data['category'] ?? null) === 'chat' && !empty($data['claim_id'])) {
            $claim = ItemClaim::whereKey($data['claim_id'])->where('user_id', $request->user()->id)->firstOrFail();
            return redirect()->route('user.claims.show', ['claim' => $claim->id, 'chat' => 1]);
        }

        if ($matchAction === 'claim' && !empty($data['item_id'])) {
            return redirect()->route('user.items.show', (int) $data['item_id']);
        }

        if (!empty($data['claim_id'])) {
            $claim = ItemClaim::whereKey($data['claim_id'])->where('user_id', $request->user()->id)->firstOrFail();
            return redirect()->route('user.claims.show', $claim);
        }

        if (!empty($data['item_id'])) {
            return redirect()->route('user.reports.show', (int) $data['item_id']);
        }

        return redirect()->route('user.reports.index');
    }

    /**
     * Menandai satu notifikasi sebagai sudah dibaca.
     */
    public function read(Request $request, string $id)
    {
        $notification = $request->user()
            ->notifications()
            ->whereKey($id)
            ->firstOrFail();

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        return back()->with('success', 'Notifikasi berhasil ditandai dibaca.');
    }

    /**
     * Menandai seluruh notifikasi sebagai sudah dibaca.
     */
    public function readAll(Request $request)
    {
        $updated = $request->user()
            ->unreadNotifications()
            ->update([
                'read_at' => now(),
            ]);

        return back()->with(
            'success',
            $updated > 0
                ? 'Semua notifikasi berhasil ditandai dibaca.'
                : 'Tidak ada notifikasi baru yang perlu dibaca.'
        );
    }

    /**
     * Menampilkan halaman profil pengguna.
     */
    public function profile()
    {
        return view('user.profile.index');
    }

    /**
     * Menampilkan halaman edit profil pengguna secara terpisah.
     */
    public function editProfile()
    {
        return view('user.profile.edit');
    }

    /**
     * Menampilkan foto profil pengguna.
     */
    public function profilePhoto(Request $request)
    {
        $path = $request->user()->profile_photo_path;
        $disk = Storage::disk('public');

        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    /**
     * Memperbarui nama dan foto pengguna.
     */
    public function updateAdminPhoto(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        return $this->saveProfile($request, true);
    }

    public function updateProfile(Request $request)
    {
        return $this->saveProfile($request);
    }

    private function saveProfile(Request $request, bool $photoOnly = false)
    {
        $data = $request->validate([
            'name' => $photoOnly ? ['exclude'] : ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'gender' => $photoOnly ? ['exclude'] : ['nullable', 'in:male,female'],
            'phone_country_code' => $photoOnly ? ['exclude'] : ['nullable', 'regex:/^\+[1-9][0-9]{0,3}$/'],
            'phone_number' => $photoOnly ? ['exclude'] : ['nullable', 'string', 'max:20', 'regex:/^[0-9\s().-]*$/'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Gunakan foto JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'phone_country_code.regex' => 'Kode negara tidak valid.',
            'phone_number.regex' => 'Nomor handphone hanya boleh berisi angka.',
        ]);

        // Nomor disimpan dalam format internasional E.164 agar konsisten untuk Indonesia
        // maupun nomor luar negeri. Prefix 0 lokal Indonesia otomatis dihilangkan.
        $normalizedPhone = null;
        if (!$photoOnly) {
            $rawPhone = preg_replace('/\D+/', '', (string) ($data['phone_number'] ?? ''));
            if ($rawPhone !== '') {
                $countryCode = (string) ($data['phone_country_code'] ?? '+62');
                if ($countryCode === '+62' && str_starts_with($rawPhone, '0')) {
                    $rawPhone = substr($rawPhone, 1);
                }
                $totalDigits = strlen(ltrim($countryCode, '+') . $rawPhone);
                if ($totalDigits < 8 || $totalDigits > 15 || $rawPhone === '') {
                    throw ValidationException::withMessages([
                        'phone_number' => 'Nomor tidak valid. Periksa kode negara dan nomor handphone aktif (8–15 digit).',
                    ]);
                }
                $normalizedPhone = $countryCode . $rawPhone;
            }
        }

        $userId = $request->user()->getKey();
        $disk = Storage::disk('public');
        $newPath = null;

        // Simpan foto baru jika pengguna memilih file.
        if ($request->hasFile('photo') && !($photoOnly && $request->boolean('remove_photo'))) {
            $newPath = $disk->putFile(
                "profile-photos/{$userId}",
                $request->file('photo')
            );

            if (!$newPath) {
                return back()
                    ->withInput($request->only('name'))
                    ->withErrors([
                        'photo' => 'Foto gagal disimpan. Silakan pilih ulang foto.',
                    ]);
            }
        }

        try {
            $oldPath = DB::transaction(function () use ($request, $userId, $data, $newPath, $photoOnly, $normalizedPhone) {
                $user = $request->user()
                    ->newQuery()
                    ->lockForUpdate()
                    ->findOrFail($userId);

                $previousPath = $user->profile_photo_path;
                if (!$photoOnly) {
                    $user->name = $data['name'];
                    $user->gender = $data['gender'] ?? null;
                    $user->phone = $normalizedPhone;
                }

                if ($newPath !== null) {
                    $user->profile_photo_path = $newPath;
                } elseif ($request->boolean('remove_photo')) {
                    $user->profile_photo_path = null;
                }

                $user->save();

                return $previousPath !== $user->profile_photo_path
                    ? $previousPath
                    : null;
            });
        } catch (\Throwable $exception) {
            if ($newPath !== null) {
                $disk->delete($newPath);
            }

            throw $exception;
        }

        // Hapus foto lama setelah perubahan berhasil disimpan.
        if ($oldPath) {
            $disk->delete($oldPath);
        }

        $message = 'Profil berhasil diperbarui.';

        if ($newPath !== null) {
            $message = 'Foto profil berhasil diperbarui.';
        } elseif ($request->boolean('remove_photo')) {
            $message = 'Foto profil berhasil dihapus.';
        }

        return redirect()
            ->route($photoOnly ? 'admin.profile.index' : 'user.profile.index')
            ->with($photoOnly ? 'success' : 'profile_toast', $message);
    }

    /**
     * Memperbarui kata sandi pengguna.
     */
    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => [
                'required',
                'current_password',
            ],
            'password' => [
                'required',
                'confirmed',
                Password::min(8),
            ],
        ], [
            'current_password.required' =>
                'Kata sandi saat ini wajib diisi.',

            'current_password.current_password' =>
                'Kata sandi saat ini tidak sesuai.',

            'password.required' =>
                'Kata sandi baru wajib diisi.',

            'password.confirmed' =>
                'Konfirmasi kata sandi tidak cocok.',
        ]);

        $request->user()->update([
            'password' => $data['password'],
        ]);

        $request->session()->regenerate();

        return redirect()
            ->route('user.profile.index')
            ->with(
                'profile_toast',
                'Kata sandi berhasil diperbarui.'
            );
    }
}