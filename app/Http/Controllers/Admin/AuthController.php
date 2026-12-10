<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): RedirectResponse
    {
        if ($request->session()->get('admin_authenticated')) {
            return redirect()->route('admin.index');
        }

        $key = 'admin-login:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'password' => 'چند ثانیه صبر کنید و دوباره تلاش کنید. ('.$seconds.' ثانیه)',
            ]);
        }

        $hash = (string) config('catalogue.admin_password_hash');

        // password_verify detects the hash algorithm (bcrypt, argon2id, ...)
        // instead of relying on the configured hasher, which used to throw.
        if ($hash === '' || ! password_verify((string) $request->validated('password'), $hash)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'password' => 'رمز واردشده درست نیست.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('admin_authenticated', true);

        return redirect()->to($this->intendedTarget($request));
    }

    /**
     * Resolve the page the admin asked for before signing in.
     *
     * Only the path is reused and it is rebuilt from the configured URL, so a
     * stored address can never point the browser at another origin or at a
     * plain http address, where the secure session cookie is not sent back.
     */
    private function intendedTarget(Request $request): string
    {
        $intended = (string) $request->session()->pull('url.intended', '');
        $path = (string) parse_url($intended, PHP_URL_PATH);

        if ($path === '' || $path === '/' || $path === '/admin' || $path === '/admin/login') {
            return route('admin.index');
        }

        $query = parse_url($intended, PHP_URL_QUERY);

        return url($path).(is_string($query) && $query !== '' ? '?'.$query : '');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.index');
    }
}
