<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DataJamaah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): SymfonyRedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            return $this->redirectFailed();
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return $this->redirectFailed();
        }

        if (! $this->hasVerifiedEmail($googleUser)) {
            return $this->redirectWithError('Email akun Google ini belum terverifikasi.');
        }

        $googleId = (string) $googleUser->getId();
        $email = Str::lower((string) $googleUser->getEmail());

        if ($googleId === '' || $email === '') {
            return $this->redirectFailed();
        }

        $user = $this->findOrCreateUser($googleUser, $googleId, $email);

        if ($user === null) {
            return $this->redirectWithError('Email ini sudah tertaut ke akun Google lain. Hubungi Admin.');
        }

        app(DataJamaah::class)->tautkanLewatEmail($user);

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        if (! $user->dataDiriLengkap()) {
            return redirect()->route('akun');
        }

        $defaultRedirect = $user->isPengurus()
            ? '/dashboard'
            : route('beranda');

        return redirect()->intended($defaultRedirect);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }

    private function redirectFailed(): RedirectResponse
    {
        return $this->redirectWithError('Login Google dibatalkan atau gagal. Silakan coba lagi.');
    }

    private function redirectWithError(string $message): RedirectResponse
    {
        return redirect()
            ->route('login')
            ->with('error', $message);
    }

    private function hasVerifiedEmail(SocialiteUser $googleUser): bool
    {
        $raw = method_exists($googleUser, 'getRaw')
            ? $googleUser->getRaw()
            : ($googleUser->user ?? []);

        return ($raw['email_verified'] ?? false) === true;
    }

    private function findOrCreateUser(SocialiteUser $googleUser, string $googleId, string $email): ?User
    {
        $user = User::query()->where('google_id', $googleId)->first();

        if ($user === null) {
            $userByEmail = User::query()->where('email', $email)->first();

            // Tolak tautan lewat email bila akun sudah terikat ke google_id lain.
            if ($userByEmail !== null && $userByEmail->google_id !== null) {
                return null;
            }

            $user = $userByEmail;
        }

        if ($user !== null) {
            $user->update([
                'google_id' => $googleId,
                'name' => filled($googleUser->getName()) ? (string) $googleUser->getName() : $user->name,
                'avatar' => $googleUser->getAvatar(),
            ]);

            return $user;
        }

        return User::query()->create([
            'name' => filled($googleUser->getName()) ? (string) $googleUser->getName() : Str::before($email, '@'),
            'email' => $email,
            'google_id' => $googleId,
            'avatar' => $googleUser->getAvatar(),
        ]);
    }
}
