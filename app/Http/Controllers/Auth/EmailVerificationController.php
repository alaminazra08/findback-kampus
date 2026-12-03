<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        // The signed, unexpired verification URL is the proof of email ownership.
        // Regenerate the session before authenticating to avoid session fixation.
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
