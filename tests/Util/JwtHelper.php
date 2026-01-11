<?php
namespace App\Tests\Util;

use ApiPlatform\Symfony\Bundle\Test\Client as ApiClient;

/**
 * Helper to obtain JWT tokens from the /api/auth endpoint using the ApiPlatform test client.
 */
final class JwtHelper
{
    /**
     * Obtain a JWT token using the /api/auth endpoint
     *
     * @param ApiClient $client
     * @param string    $login
     * @param string    $plainPassword The user's plain password
     *
     * @return string The JWT token
     */
    public static function obtainToken(ApiClient $client, string $login, string $plainPassword): string
    {
        $response = $client->request('POST', '/api/auth', [
            'json' => [
                'login'    => $login,
                'password' => $plainPassword,
            ],
        ]);

        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException('Failed to obtain JWT token. Status code: '.$response->getStatusCode());
        }

        $data = $response->toArray(false);
        if (!isset($data['token']) || !is_string($data['token'])) {
            throw new \RuntimeException('JWT token not found in response payload.');
        }

        return $data['token'];
    }
}
