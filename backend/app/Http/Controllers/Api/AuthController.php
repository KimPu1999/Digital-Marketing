<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Services\SecurityAuditService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        return $this->authenticate($request, true);
    }

    public function customerLogin(LoginRequest $request)
    {
        return $this->authenticate($request, false);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:12', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'terms' => ['accepted'],
        ]);
        $data['email'] = Str::lower(trim($data['email']));
        unset($data['terms']);
        $user = User::create($data + ['status' => 'active']);
        $customerRole = Role::firstOrCreate(['slug' => 'customer'], ['name' => 'Customer']);
        $user->roles()->sync([$customerRole->id]);
        $user->sendEmailVerificationNotification();

        return UserResource::make($user->load('roles'))->additional(['message' => 'Account created. Check your email to verify your address.'])->response()->setStatusCode(201);
    }

    public function logout(Request $request)
    {
        app(SecurityAuditService::class)->event($request, 'logout', 'info', $request->user());
        app(SecurityAuditService::class)->revokeCurrentSession($request);
        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['data' => null, 'message' => 'Signed out.']);
    }

    public function me(Request $request)
    {
        return new UserResource($request->user()->load('roles.permissions'));
    }

    public function forgotPassword(ForgotPasswordRequest $request)
    {
        Password::sendResetLink(['email' => Str::lower(trim($request->string('email')->toString()))]);

        return response()->json(['message' => 'If the account exists, a reset link has been sent.']);
    }

    public function resetPassword(ResetPasswordRequest $request)
    {
        $status = Password::reset($request->validated(), function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60), 'password_changed_at' => now()])->save();
            event(new PasswordReset($user));
        });

        return response()->json(['message' => $status === Password::PASSWORD_RESET ? 'Password reset.' : 'Unable to reset the password.'], $status === Password::PASSWORD_RESET ? 200 : 422);
    }

    public function verifyEmail(Request $request, int $id)
    {
        abort_unless($request->hasValidSignature(), 403, 'The verification link is invalid or expired.');
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), (string) $request->query('hash')), 403, 'The verification link is invalid or expired.');
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->to(rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/').'/verify-email?verified=1');
    }

    public function resendVerification(Request $request)
    {
        abort_if($request->user()->hasVerifiedEmail(), 422, 'Email address is already verified.');
        $request->user()->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification email sent.']);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'timezone' => ['required', 'timezone'],
            'language' => ['required', 'string', 'max:10'],
            'theme' => ['required', Rule::in(['system', 'light', 'dark'])],
        ]);
        $request->user()->update($data);

        return new UserResource($request->user()->fresh()->load('roles.permissions'));
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate(['current_password' => ['required', 'current_password:web'], 'password' => ['required', 'string', 'min:8', 'max:12', 'confirmed']]);
        $request->user()->forceFill(['password' => $data['password'], 'password_changed_at' => now()])->save();
        $request->session()->regenerate();
        app(SecurityAuditService::class)->event($request, 'password.changed', 'info', $request->user());

        return response()->json(['message' => 'Password changed successfully.']);
    }

    private function authenticate(LoginRequest $request, bool $administrator)
    {
        $credentials = ['email' => Str::lower(trim($request->string('email')->toString())), 'password' => $request->string('password')->toString()];
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            app(SecurityAuditService::class)->login($request, null, $credentials['email'], 'failure', 'invalid_credentials');

            return response()->json(['message' => 'The provided credentials are incorrect.'], 422);
        }
        $user = $request->user()->load('roles.permissions');
        $inactive = ! $user->isActive();
        $wrongArea = $administrator ? ! $user->isAdministrator() : $user->isAdministrator();
        if ($inactive || $wrongArea || ($administrator && ! $user->hasVerifiedEmail())) {
            app(SecurityAuditService::class)->login($request, $user, $credentials['email'], 'denied', 'area_not_authorized');
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            $message = $inactive
                ? 'This account is inactive. Ask an administrator to activate it before signing in.'
                : ($administrator && ! $user->hasVerifiedEmail()
                    ? 'Verify your administrator email address before signing in.'
                    : ($administrator
                        ? 'This is a customer account. Sign in through the customer portal.'
                        : 'This is an administrator account. Sign in through the administrator portal.'));

            return response()->json(['message' => $message], 403);
        }
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }
        $user->forceFill(['last_login_at' => now()])->save();
        $audit = app(SecurityAuditService::class);
        $audit->login($request, $user, $credentials['email'], 'success', null, ['area' => $administrator ? 'administrator' : 'customer']);
        $audit->sessionStarted($request, $user);

        return new UserResource($user->fresh()->load('roles.permissions'));
    }
}
