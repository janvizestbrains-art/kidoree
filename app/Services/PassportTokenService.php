<?php

namespace App\Services;

use App\Models\User;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\TokenRepository;
use Illuminate\Support\Str;

class PassportTokenService
{
    protected $clientRepository;
    protected $tokenRepository;

    public function __construct(
        ClientRepository $clientRepository,
        TokenRepository $tokenRepository
    ) {
        $this->clientRepository = $clientRepository;
        $this->tokenRepository = $tokenRepository;
    }

    /**
     * Create shorter access and refresh tokens for a user
     * Generates 40-60 character tokens instead of long JWTs
     */
    public function createTokens(User $user, Client $client, string $password = ''): array
    {
        // Helper to generate alphanumeric strings (numbers and letters)
        $generateAlphanumeric = function (int $length): string {
            $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $randomString = '';
            $max = strlen($characters) - 1;
            for ($i = 0; $i < $length; $i++) {
                $randomString .= $characters[random_int(0, $max)];
            }
            return $randomString;
        };

        // Generate access token components: 40-character alphanumeric ID for DB + 120-character suffix for client
        $tokenId = $generateAlphanumeric(40);

        // Create OAuth token record in database
        $token = \Laravel\Passport\Token::create([
            'id' => $tokenId,
            'user_id' => $user->id,
            'client_id' => $client->id,
            'name' => 'API Token',
            'scopes' => ['*'],
            'revoked' => false,
            'expires_at' => now()->addMinutes(config('passport.token_lifetime', 6 * 30 * 24 * 60)), // Default 6 months
        ]);

        // Passport's oauth_refresh_tokens.id column is char(80).
        // Keep the public token 160 characters by appending an 80-character suffix.
        $refreshId = $generateAlphanumeric(80);
        $refreshSuffix = $generateAlphanumeric(80);

        // Create refresh token record with an 80-character alphanumeric ID
        \Laravel\Passport\RefreshToken::create([
            'id' => $refreshId,
            'access_token_id' => $token->id,
            'revoked' => false,
            'expires_at' => now()->addDays(config('passport.refresh_token_lifetime_days', 365)),
        ]);

        // Compose 160-character alphanumeric tokens for client use
        return [
            'accessToken' => $tokenId . $generateAlphanumeric(120),
            'refreshToken' => $refreshId . $refreshSuffix,
            'expiresAt' => $token->expires_at->toISOString(),
        ];
    }

    /**
     * Refresh tokens using refresh token
     */
    public function refreshTokens(string $refreshTokenId): ?array
    {
        // Provided token is 160 characters; DB ID is the first 80 characters
        $refreshId = substr($refreshTokenId, 0, 80);

        // Find refresh token by its stored 80-character alphanumeric ID
        $refreshToken = \Laravel\Passport\RefreshToken::where('id', $refreshId)
            ->where('revoked', false)
            ->where('expires_at', '>', now())
            ->first();

        if (!$refreshToken) {
            return ['error' => 'invalid_refresh_token'];
        }

        $accessToken = \Laravel\Passport\Token::find($refreshToken->access_token_id);
        if (!$accessToken || $accessToken->revoked) {
            return ['error' => 'access_token_revoked'];
        }

        $user = User::find($accessToken->user_id);
        if (!$user) {
            return ['error' => 'user_not_found'];
        }

        // Revoke old tokens
        $accessToken->revoke();
        $refreshToken->revoke();

        // Create new client
        $client = $this->getPasswordClient();

        // Create new 160-character alphanumeric tokens
        return $this->createTokens($user, $client, ''); // Password not needed for refresh
    }

    /**
     * Get or create password grant client
     */
    public function getPasswordClient(): Client
    {
        $client = Client::query()
            ->where('revoked', false)
            ->latest()
            ->get()
            ->first(fn (Client $client) => $client->hasGrantType('password'));

        if (!$client) {
            $client = $this->clientRepository->createPasswordGrantClient(
                'Password Grant Client'
            );
        }

        return $client;
    }
}
