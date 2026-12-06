<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function notice(): View|RedirectResponse
    {
        $user = request()->user();

        if ($user && $user->hasVerifiedEmail()) {
            return redirect()->route($user->dashboardRoute());
        }

        return view('auth.verify-email');
    }

    /**
     * Verify the signed email link without requiring the registration browser session.
     * This lets a user open the verification email on another device and continue
     * directly to the dashboard after the signed link proves ownership of the email.
     */
    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::query()->findOrFail($id);

        abort_unless(
            hash_equals(sha1($user->getEmailForVerification()), $hash),
            403,
            'Tautan verifikasi tidak valid.'
        );

        // Kunci baris agar dua klik hampir bersamaan tidak sama-sama
        // dianggap sebagai verifikasi pertama.
        [$user, $alreadyVerified] = DB::transaction(function () use ($id): array {
            $lockedUser = User::query()
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedUser->hasVerifiedEmail()) {
                return [$lockedUser, true];
            }

            $lockedUser->markEmailAsVerified();
            event(new Verified($lockedUser));

            return [$lockedUser, false];
        });

        // Tautan hanya boleh membuat sesi login pada verifikasi pertama.
        // Klik ulang setelah logout harus kembali ke halaman login.
        if ($alreadyVerified) {
            if (Auth::check() && (int) Auth::id() === (int) $user->id) {
                return redirect()->route($user->dashboardRoute());
            }

            return redirect()->route('login')
                ->with('success', 'Email akun ini sudah diverifikasi. Silakan login untuk masuk kembali.');
        }

        // Verifikasi pertama menjadi bukti kepemilikan email dan langsung
        // membuat sesi login, termasuk bila tautan dibuka dari perangkat lain.
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->dashboardRoute())
            ->with('success', 'Alamat email berhasil diverifikasi. Selamat datang di FindBack Kampus!');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route($user->dashboardRoute());
        }

        $user->sendEmailVerificationNotification();

        return back()->with('status', 'Tautan verifikasi baru telah dikirim. Periksa kotak masuk atau folder spam Gmail Anda.');
    }
}
