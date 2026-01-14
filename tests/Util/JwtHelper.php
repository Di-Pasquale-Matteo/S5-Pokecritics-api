<?php

namespace App\Tests\Util;

use Symfony\Contracts\HttpClient\ResponseInterface;

class JwtHelper
{
    public static function extractJwtFromResponse(ResponseInterface $response): string
    {
        $headers = $response->getHeaders(false);

        if (!isset($headers['set-cookie'])) {
            throw new \RuntimeException('No Set-Cookie header found.');
        }

        foreach ($headers['set-cookie'] as $cookie) {
            if (str_starts_with($cookie, 'BEARER=')) {
                // BEARER=xxx.yyy.zzz; Path=/; HttpOnly; ...
                return explode(';', substr($cookie, 7))[0];
            }
        }

        throw new \RuntimeException('JWT token not found in cookies.');
    }
}
