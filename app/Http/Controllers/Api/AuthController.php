<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

/**
 * Handles user authentication: registration, login, logout.
 *
 * Supports optional two-factor authentication during login
 * and device-aware token expiration (browser vs PWA).
 */
class AuthController extends Controller
{
    public function __construct(private readonly Google2FA $google2fa)
    {
        // Inject Google2FA
    }

    /**
     * Register a new user account.
     *
     * Creates the user with a default 'member' role,
     * optionally stores a profile image, and returns
     * an API token valid for 7 days.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'image'    => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:2048',
        ]);

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('users', 'public')
            : null;

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role'     => 'member', // Always default; never accept from client input.
            'image'    => $imagePath,
        ]);

        $token = $user->createToken('auth-token', ['*'], now()->addDays(7))->plainTextToken;

        return response()->json([
            'user'  => new UserResource($user),
            'token' => $token,
        ], 201);
    }

    /**
     * Authenticate a user and issue an API token.
     *
     * If the user has 2FA enabled and no code is provided,
     * returns a prompt for the second factor without issuing a token.
     * Token lifetime depends on device type: 7 days for browsers,
     * no expiration for PWA installations.
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'       => 'required|email',
            'password'    => 'required',
            'code'        => 'nullable|string',
            'device_type' => 'nullable|string|in:browser,pwa',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        // Handle two-factor authentication if enabled on the account.
        if ($user->two_factor_secret) {
            $this->verifyTwoFactorCode($user, $request->code);
        }

        $deviceType = $request->input('device_type', 'browser');
        $expiresAt  = $deviceType === 'pwa' ? null : now()->addDays(7);

        $token = $user->createToken('auth-token', ['*'], $expiresAt)->plainTextToken;

        return response()->json([
            'user'        => new UserResource($user),
            'token'       => $token,
            'device_type' => $deviceType,
        ]);
    }

    /**
     * Revoke the current access token (logout).
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }

    /**
     * Return the currently authenticated user's profile.
     */
    public function user(Request $request): JsonResponse
    {
        return response()->json(new UserResource($request->user()));
    }

    /**
     * Verify the 2FA code during login.
     *
     * If no code was submitted, responds with a 2FA prompt
     * so the frontend knows to show the code input field.
     * Also checks recovery codes as a fallback.
     *
     * @throws ValidationException
     */
    private function verifyTwoFactorCode(User $user, ?string $code): void
    {
        // No code provided yet — ask the frontend to collect it.
        if (! $code) {
            abort(response()->json([
                'two_factor' => true,
                'message'    => 'Two-factor authentication required.',
            ], 200));
        }

        // Try TOTP code first, then fall back to recovery codes.
        $validTotp = $this->google2fa->verifyKey(
            decrypt($user->two_factor_secret),
            $code
        );

        if ($validTotp) {
            return;
        }

        // Check if the code matches a recovery code.
        $recoveryCodes = $user->recoveryCodes();
        if (in_array($code, $recoveryCodes, true)) {
            // Consume the recovery code so it cannot be reused.
            $user->replaceRecoveryCode($code);
            return;
        }

        throw ValidationException::withMessages([
            'code' => [__('auth.two_factor_invalid')],
        ]);
    }
}
