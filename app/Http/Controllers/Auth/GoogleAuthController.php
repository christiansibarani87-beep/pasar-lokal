<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/** Login/daftar dengan akun Google (OAuth 2.0 authorization code, tanpa paket tambahan). */
class GoogleAuthController extends Controller
{
    private function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    private function redirectUri(): string
    {
        return config('services.google.redirect') ?: route('auth.google.callback');
    }

    public function redirect(Request $request): RedirectResponse
    {
        abort_unless($this->configured(), 404);

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]));
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless($this->configured(), 404);

        $fail = fn (string $msg) => redirect()->route('login')->withErrors(['email' => $msg]);

        $state = $request->session()->pull('google_oauth_state');
        if ($request->filled('error') || !$request->filled('code')) {
            return $fail('Login dengan Google dibatalkan.');
        }
        if (!is_string($state) || !hash_equals($state, (string) $request->query('state'))) {
            return $fail('Sesi login Google tidak valid. Silakan coba lagi.');
        }

        try {
            $token = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'code' => $request->query('code'),
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ]);
            if (!$token->successful() || blank($token->json('access_token'))) {
                Log::warning('Google token gagal', ['status' => $token->status(), 'body' => $token->json('error')]);

                return $fail('Tidak dapat memverifikasi akun Google. Silakan coba lagi.');
            }

            $profile = Http::withToken($token->json('access_token'))->timeout(10)
                ->get('https://openidconnect.googleapis.com/v1/userinfo');
        } catch (Throwable $e) {
            Log::warning('Google OAuth error', ['error' => $e->getMessage()]);

            return $fail('Layanan Google tidak dapat dihubungi. Silakan coba lagi.');
        }

        $sub = (string) $profile->json('sub');
        $email = Str::lower((string) $profile->json('email'));
        if (!$profile->successful() || $sub === '' || $email === '' || $profile->json('email_verified') !== true) {
            return $fail('Email akun Google belum terverifikasi.');
        }

        $user = User::where('google_id', $sub)->first() ?? User::where('email', $email)->first();
        if ($user) {
            // Tautkan akun lama ber-email sama (email sudah diverifikasi Google).
            $user->forceFill(array_filter([
                'google_id' => $user->google_id ?: $sub,
                'email_verified_at' => $user->email_verified_at ?: now(),
            ]))->save();

            return $this->loginAndGo($request, $user);
        }

        $request->session()->put('google_pending', [
            'sub' => $sub, 'email' => $email,
            'name' => Str::limit((string) ($profile->json('name') ?: Str::before($email, '@')), 255, ''),
        ]);

        return redirect()->route('auth.google.complete');
    }

    /** Pengguna baru memilih peran (pembeli/penjual) sebelum akun dibuat. */
    public function complete(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('google_pending');
        if (!$pending) {
            return redirect()->route('login');
        }

        return view('auth.google-complete', ['pending' => $pending]);
    }

    public function store(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('google_pending');
        if (!$pending) {
            return redirect()->route('login');
        }

        $request->merge(['whatsapp_phone' => $request->filled('whatsapp_phone')
            ? (PhoneNumber::local($request->input('whatsapp_phone')) ?? $request->input('whatsapp_phone'))
            : null]);

        $data = $request->validate([
            'role' => ['required', 'in:seller,buyer'],
            'whatsapp_phone' => ['nullable', 'string', 'max:20', PhoneNumber::uniqueRule()],
            'whatsapp_opt_in' => ['nullable', 'boolean'],
        ]);

        // Email bisa saja didaftarkan orang lain selagi form ini terbuka.
        if (User::where('email', $pending['email'])->orWhere('google_id', $pending['sub'])->exists()) {
            $request->session()->forget('google_pending');

            return redirect()->route('login')->withErrors(['email' => 'Akun sudah terdaftar. Silakan masuk.']);
        }

        $user = User::create([
            'name' => $pending['name'],
            'email' => $pending['email'],
            'password' => Hash::make(Str::random(40)), // login via Google; bisa atur password lewat "Lupa password"
            'role' => $data['role'],
            'whatsapp_phone' => $data['whatsapp_phone'] ?? null,
            'whatsapp_opt_in' => (bool) ($data['whatsapp_opt_in'] ?? false),
        ]);
        $user->forceFill(['google_id' => $pending['sub'], 'email_verified_at' => now()])->save();

        $request->session()->forget('google_pending');
        event(new Registered($user));

        return $this->loginAndGo($request, $user);
    }

    private function loginAndGo(Request $request, User $user): RedirectResponse
    {
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
