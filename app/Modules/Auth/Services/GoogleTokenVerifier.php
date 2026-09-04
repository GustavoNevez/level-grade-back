<?php

namespace App\Modules\Auth\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class GoogleTokenVerifier
{
    /**
     * @return array{email: string, name: string|null, sub: string|null}
     */
    public function verifyIdToken(string $idToken): array
    {
        $response = Http::acceptJson()
            ->timeout(10)
            ->get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $idToken,
            ]);

        if ($response->failed()) {
            throw ValidationException::withMessages([
                'id_token' => ['Google token could not be verified.'],
            ]);
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw ValidationException::withMessages([
                'id_token' => ['Google token payload is invalid.'],
            ]);
        }

        $clientId = (string) config('services.google.client_id', '');
        if ($clientId !== '' && ($payload['aud'] ?? null) !== $clientId) {
            throw ValidationException::withMessages([
                'id_token' => ['Google token audience is invalid.'],
            ]);
        }

        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $emailVerified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($email === '' || ! $emailVerified) {
            throw ValidationException::withMessages([
                'id_token' => ['Google account must provide a verified e-mail.'],
            ]);
        }

        return [
            'email' => $email,
            'name' => filled($payload['name'] ?? null) ? trim((string) $payload['name']) : null,
            'sub' => filled($payload['sub'] ?? null) ? (string) $payload['sub'] : null,
        ];
    }
}
