<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\RegistrationAdminNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | 01. REGISTRATION
    |--------------------------------------------------------------------------
    */

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request, RegistrationAdminNotifier $registrationNotifier): RedirectResponse
    {
        // Normalisasi email sebelum validasi agar duplikat dengan perbedaan
        // huruf besar/kecil atau spasi tetap ditolak secara konsisten.
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'email.unique' => 'Email ini sudah terdaftar. Silakan login atau gunakan email lain.',
        ]);

        $user = new User();

        $user->name = $validated['name'];
        $user->email = Str::lower($validated['email']);
        $user->password = $validated['password'];
        $user->role = 'user';

        $user->save();

        $registrationNotifier->notify($user, 'Email');

        // Kirim tautan verifikasi ke alamat email yang didaftarkan.
        $user->sendEmailVerificationNotification();

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()
            ->route('verification.notice')
            ->with('status', 'Pendaftaran berhasil. Silakan periksa email Anda untuk memverifikasi akun FindBack.');
    }

    /*
    |--------------------------------------------------------------------------
    | 02. LOGIN
    |--------------------------------------------------------------------------
    */

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['email'] = Str::lower($credentials['email']);

        $throttleKey = 'login:' . $credentials['email'] . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        $user = $request->user();

        if (!$user->isAdmin() && !$user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('status', 'Akun Anda belum diverifikasi. Silakan periksa email atau kirim ulang tautan verifikasi.');
        }

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('dashboard');
    }

    /*
    |--------------------------------------------------------------------------
    | 03. USER DASHBOARD
    |--------------------------------------------------------------------------
    */

    public function dashboard(Request $request): View|RedirectResponse
    {
        // Redirect old dashboard catalog links to the single catalog.
        if ($request->boolean('all') || $request->filled('type') || $request->filled('location') || $request->filled('date')) {
            return redirect()->route('user.items.index', $request->only(['search', 'type', 'location', 'date', 'sort', 'page']));
        }
        $search = trim($request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '');
        $userId = Auth::id();

        /*
        |--------------------------------------------------------------------------
        | STATISTIK LAPORAN
        |--------------------------------------------------------------------------
        */

        $reports = DB::table('lost_found_items')->where('user_id', $userId);

        $reportCounts = (clone $reports)
            ->selectRaw(
                "COUNT(*) AS total"
                . ", COUNT(CASE WHEN type = 'lost' THEN 1 END) AS lost"
                . ", COUNT(CASE WHEN type = 'found' THEN 1 END) AS found"
                . ", COUNT(CASE WHEN status = 'pending' THEN 1 END) AS pending"
            )
            ->first();

        $totalReports = (int) $reportCounts->total;
        $lostReports = (int) $reportCounts->lost;
        $foundReports = (int) $reportCounts->found;
        $pendingReports = (int) $reportCounts->pending;

        /*
        |--------------------------------------------------------------------------
        | RIWAYAT LAPORAN TERBARU
        |--------------------------------------------------------------------------
        */

        $recentReports = (clone $reports)
            ->select([
                'id',
                'title',
                'type',
                'location',
                'event_date',
                'status',
                'photo_path',
                'created_at',
            ])
            ->latest('created_at')
            ->limit(4)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | STATISTIK KLAIM
        |--------------------------------------------------------------------------
        */

        $claims = DB::table('item_claims')->where('user_id', $userId);

        $claimCounts = $claims
            ->selectRaw(
                "COUNT(*) AS total"
                . ", COUNT(CASE WHEN status = 'pending' THEN 1 END) AS pending"
                . ", COUNT(CASE WHEN status = 'approved' THEN 1 END) AS approved"
                . ", COUNT(CASE WHEN status = 'rejected' THEN 1 END) AS rejected"
                . ", COUNT(CASE WHEN status = 'returned' THEN 1 END) AS returned"
            )
            ->first();

        $totalClaims = (int) $claimCounts->total;
        $pendingClaims = (int) $claimCounts->pending;
        $approvedClaims = (int) $claimCounts->approved;
        $rejectedClaims = (int) $claimCounts->rejected;
        $returnedClaims = (int) $claimCounts->returned;

        /*
        |--------------------------------------------------------------------------
        | RIWAYAT KLAIM TERBARU
        |--------------------------------------------------------------------------
        */

        $recentClaims = DB::table('item_claims as claims')
            ->leftJoin('lost_found_items as items', 'items.id', '=', 'claims.lost_found_item_id')
            ->where('claims.user_id', $userId)
            ->select([
                'claims.id',
                'claims.status',
                'claims.created_at',
                'claims.returned_at',
                'items.title as item_title',
            ])
            ->latest('claims.created_at')
            ->limit(5)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | KIRIM DATA KE DASHBOARD
        |--------------------------------------------------------------------------
        */

        $publicItems = \App\Services\PublicItemSearch::query($search)
            ->latest('created_at')->orderByDesc('id');
        $latestItems = $search === '' ? $publicItems->limit(4)->get()
            : $publicItems->paginate(12)->withQueryString()->fragment('barang-terbaru');
        return view(
            'user.dashboard',
            compact(
                'latestItems',
                'search',
                'totalReports',
                'lostReports',
                'foundReports',
                'pendingReports',
                'recentReports',
                'totalClaims',
                'pendingClaims',
                'approvedClaims',
                'rejectedClaims',
                'returnedClaims',
                'recentClaims',
            ),
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 04. LOGOUT
    |--------------------------------------------------------------------------
    */

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('logout_success', 'Anda berhasil keluar dari FindBack Kampus.');
    }
}
