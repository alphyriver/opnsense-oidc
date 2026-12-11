<?php

declare(strict_types=1);

namespace OPNsense\Oidc\Tests;

use JakubOnderka\OpenIDConnectClient;
use PHPUnit\Framework\TestCase;

$lib = dirname(__DIR__) . '/src/opnsense/mvc/app/library/OPNsense/Oidc/lib';
require_once $lib . '/Jwt.php';
require_once $lib . '/Jwks.php';
require_once $lib . '/Jwe.php';
require_once $lib . '/OpenIDConnectClient.php';

final class OidcDisableRequestObjectTest extends TestCase
{
    public function testDisablingJwtSecuredAuthorizationRequestSendsPlainQueryParams(): void
    {
        $client = new class ('https://idp.example.com', 'client-id', 'client-secret') extends OpenIDConnectClient {
            public array $store = [];
            public ?string $redirectedTo = null;

            protected function startSession() {}
            protected function commitSession() {}
            protected function getSessionKey(string $key) { return $this->store[$key] ?? null; }
            protected function setSessionKey(string $key, string $value) { $this->store[$key] = $value; }
            protected function unsetSessionKey(string $key) { unset($this->store[$key]); }
            protected function redirect(string $url) { $this->redirectedTo = $url; }
        };

        $client->setRedirectURL('https://opnsense.example.com/api/oidc/auth/callback');
        $client->providerConfigParam([
            'issuer' => 'https://idp.example.com',
            'authorization_endpoint' => 'https://idp.example.com/authorize',
            'request_parameter_supported' => true,
            'pushed_authorization_request_endpoint' => false,
        ]);
        $client->setJwtSecuredAuthorizationRequest(false);

        $this->assertFalse($client->authenticate());
        $this->assertNotNull($client->redirectedTo);

        parse_str((string)parse_url($client->redirectedTo, PHP_URL_QUERY), $query);
        $this->assertArrayNotHasKey('request', $query);
        $this->assertSame('client-id', $query['client_id'] ?? null);
        $this->assertSame('S256', $query['code_challenge_method'] ?? null);
    }
}
