<?php

declare(strict_types=1);

namespace Tests\Application;

use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Tests\AppTestCase;

class ListPageTest extends AppTestCase
{
    public function testListRendersParticipantsAndSetsCookie(): void
    {
        $app = $this->getAppWithMockedKissj();
        $_SESSION['bearerToken'] = 'TESTTOKEN';
        $this->queueListResponse($this->loadExampleList());

        $response = $this->doRequest($app, 'GET', '/');
        $body = (string)$response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Test Event 2026', $body);
        self::assertStringContainsString('Jana Nováková', $body);
        self::assertStringContainsString('Petr Malý', $body);
        self::assertStringContainsString('Ivo Servisák', $body);
        self::assertStringContainsString('Gustav Hostů', $body);
        self::assertStringContainsString('⌛ na cestě', $body);
        self::assertStringContainsString('🎪 na akci', $body);
        self::assertStringContainsString('👋 pryč', $body);
        self::assertStringContainsString('bearerToken=TESTTOKEN', $response->getHeaderLine('Set-Cookie'));
        self::assertStringContainsString('https://kissj.test/v3/entry/participant/1', $body);
    }

    public function testExpiredTokenRedirectsToTokenForm(): void
    {
        $app = $this->getAppWithMockedKissj();
        $_SESSION['bearerToken'] = 'EXPIREDTOKEN';
        $this->mockHandler->append(new GuzzleResponse(401));

        $response = $this->doRequest($app, 'GET', '/');

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/showBearerTokenInput', $response->getHeaderLine('Location'));
    }

    public function testGuestsRenderEvenWithoutIst(): void
    {
        $app = $this->getAppWithMockedKissj();
        $_SESSION['bearerToken'] = 'TESTTOKEN';
        $list = $this->loadExampleList();
        /** @var array<string,mixed> $roles */
        $roles = $list['roles'];
        $roles['ist'] = [];
        $list['roles'] = $roles;
        $this->queueListResponse($list);

        $response = $this->doRequest($app, 'GET', '/');

        self::assertStringContainsString('Gustav Hostů', (string)$response->getBody());
    }

    public function testAdultBadgeUsesConfiguredCutoffDate(): void
    {
        $app = $this->getAppWithMockedKissj();
        $_SESSION['bearerToken'] = 'TESTTOKEN';
        $this->queueListResponse($this->loadExampleList());

        $response = $this->doRequest($app, 'GET', '/');
        $body = (string)$response->getBody();

        // Petr Malý (born 2007-01-01) is before the configured cutoff 2008-08-01 => adult
        self::assertStringNotContainsString('17-', $body);
    }
}
