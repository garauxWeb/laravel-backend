<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;

/**
 * Manages two-factor authentication (2FA) for the authenticated user.
 * Uses Laravel Fortify actions under the hood.
 */
class TwoFactorController extends Controller
{
    /**
     * Enable 2FA for the authenticated user.
     */
    public function enable(Request $request, EnableTwoFactorAuthentication $enable): JsonResponse
    {
        $enable($request->user());

        return response()->json([
            'message'             => '2FA enabled successfully.',
            'two_factor_enabled'  => true,
        ]);
    }

    /**
     * Disable 2FA for the authenticated user.
     */
    public function disable(Request $request, DisableTwoFactorAuthentication $disable): JsonResponse
    {
        $disable($request->user());

        return response()->json([
            'message'            => '2FA disabled successfully.',
            'two_factor_enabled' => false,
        ]);
    }

    /**
     * Return the QR code SVG for the authenticated user's 2FA setup.
     */
    public function qrCode(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->two_factor_secret) {
            return response()->json(['error' => '2FA is not enabled.'], 400);
        }

        return response()->json([
            'svg' => $user->twoFactorQrCodeSvg(),
        ]);
    }

    /**
     * Return the current recovery codes for the authenticated user.
     */
    public function recoveryCodes(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->two_factor_secret) {
            return response()->json(['error' => '2FA is not enabled.'], 400);
        }

        return response()->json([
            'recovery_codes' => json_decode(decrypt($user->two_factor_recovery_codes), true),
        ]);
    }

    /**
     * Regenerate recovery codes for the authenticated user.
     * Previous codes are invalidated immediately.
     */
    public function regenerateRecoveryCodes(Request $request, GenerateNewRecoveryCodes $generate): JsonResponse
    {
        $generate($request->user());

        return response()->json([
            'message'        => 'Recovery codes regenerated successfully.',
            'recovery_codes' => json_decode(decrypt($request->user()->two_factor_recovery_codes), true),
        ]);
    }
}
