<?php

namespace App\Http\Controllers;

use App\Models\CustomerAccount;
use App\Services\CustomerVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CustomerAuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('customer/auth/login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('customer.hub.index'));
    }

    public function showRegister(): Response
    {
        return Inertia::render('customer/auth/register');
    }

    public function register(
        Request $request,
        CustomerVerificationService $verification,
    ): RedirectResponse {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:customer_accounts,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $account = CustomerAccount::query()->create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'locale' => 'id',
        ]);

        Auth::guard('customer')->login($account);
        $request->session()->regenerate();

        $verification->send($account);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Akun dibuat. Silakan verifikasi email Anda untuk membuka Customer Hub.',
        ]);

        return to_route('customer.verification.notice');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerateToken();

        return to_route('home');
    }

    public function verificationNotice(Request $request): Response
    {
        return Inertia::render('customer/auth/verify', [
            'email' => $request->user('customer')->email,
        ]);
    }

    public function verifyEmail(
        Request $request,
        int $id,
        string $hash,
    ): RedirectResponse {
        $account = CustomerAccount::query()->findOrFail($id);

        if (! hash_equals(sha1(strtolower($account->email)), $hash)) {
            abort(403);
        }

        if (! $account->hasVerifiedEmail()) {
            $account->markEmailAsVerified();
        }

        Auth::guard('customer')->login($account);
        $request->session()->regenerate();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Email berhasil diverifikasi.']);

        return to_route('customer.hub.index');
    }

    public function resendVerification(
        Request $request,
        CustomerVerificationService $verification,
    ): RedirectResponse {
        $account = $request->user('customer');

        if ($account->hasVerifiedEmail()) {
            return to_route('customer.hub.index');
        }

        $verification->send($account);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Tautan verifikasi telah dibuat dan dikirim melalui email.',
        ]);

        return back();
    }
}
