<?php

namespace App\Http\Middleware;


use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\Token;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\Response;

class ValidateShortToken
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
     public function handle(Request $request, Closure $next): Response
    {
        try {
            // Try to get token from Authorization header first, then VAuthorization header
            $token = $request->bearerToken();

            if (!$token) {
                // Get token from VAuthorization header
                $vAuthHeader = $request->header('VAuthorization', '');

                if ($vAuthHeader) {
                    // Remove "Bearer " prefix if present (case-insensitive)
                    $token = preg_replace('/^Bearer\s+/i', '', trim($vAuthHeader));
                }
            }

            // Trim and validate token
            $token = trim($token ?? '');

            if (empty($token)) {
                return response()->json([
                    'status' => 401,
                    'message' => __('api.error_please_login'),
                    'data' => new \stdClass()
                ], 401);
            }

            // Access token is 160 characters (alphanumeric); DB token ID is the first 40 characters
            $tokenId = substr($token, 0, 40);

            // Validate token length (should be at least 40 characters for token ID)
            if (strlen($token) < 40 || strlen($tokenId) < 40) {
                return response()->json([
                    'status' => 401,
                    'message' => __('api.error_invalid_token'),
                    'data' => new \stdClass()
                ], 401);
            }

            // Find token in database using the first 40 characters as the token ID
            // Use Carbon for proper date comparison
            $passportToken = Token::where('id', $tokenId)
                ->where('revoked', false)
                ->where('expires_at', '>', Carbon::now())
                ->first();

            if (!$passportToken) {
                // Check if token exists but is expired or revoked for better error message
                $tokenExists = Token::where('id', $tokenId)->first();

                if ($tokenExists) {
                    if ($tokenExists->revoked) {
                        return response()->json([
                            'status' => 401,
                            'message' => __('api.error_invalid_token'),
                            'data' => new \stdClass()
                        ], 401);
                    }

                    if ($tokenExists->expires_at && $tokenExists->expires_at <= Carbon::now()) {
                        return response()->json([
                            'status' => 401,
                            'message' => __('api.error_invalid_token'),
                            'data' => new \stdClass()
                        ], 401);
                    }
                }

                return response()->json([
                    'status' => 401,
                    'message' => __('api.error_invalid_token'),
                    'data' => new \stdClass()
                ], 401);
            }

            // Set the authenticated user
            $user = \App\Models\User::find($passportToken->user_id);
            if (!$user) {
                return response()->json([
                    'status' => 401,
                    'message' => __('api.error_not_exists', ['attribute' => 'User']),
                    'data' => new \stdClass()
                ], 401);
            }

            // Set user as authenticated
            Auth::setUser($user);

            // Attach token to request for later use
            $request->attributes->set('passport_token', $passportToken);

            return $next($request);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => __('api.error_server'),
                'data' => new \stdClass()
            ], 500);
        }
    }
}
