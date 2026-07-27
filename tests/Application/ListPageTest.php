<?php

declare(strict_types=1);

namespace Tests\Application;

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
    }
}
