<?php

declare(strict_types=1);

namespace Tests\Application;

use Tests\AppTestCase;

class TokenFlowTest extends AppTestCase
{
    public function testListRedirectsToTokenFormWithoutToken(): void
    {
        $app = $this->getAppWithMockedKissj();

        $response = $this->doRequest($app, 'GET', '/');

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/showBearerTokenInput', $response->getHeaderLine('Location'));
    }

    public function testShowBearerTokenInputRendersForm(): void
    {
        $app = $this->getAppWithMockedKissj();

        $response = $this->doRequest($app, 'GET', '/showBearerTokenInput');

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('name="bearerToken"', (string)$response->getBody());
    }

    public function testSetBearerTokenStoresTokenInSessionAndRedirectsToList(): void
    {
        $app = $this->getAppWithMockedKissj();

        $response = $this->doRequest($app, 'POST', '/setBearerToken', ['bearerToken' => 'TESTTOKEN']);

        self::assertSame('TESTTOKEN', $_SESSION['bearerToken']);
        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/', $response->getHeaderLine('Location'));
    }
}
