<?php

declare(strict_types=1);

namespace Tests\Application;

use DI\Container;
use EntryKissj\Application\ApplicationGetter;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;

class DefaultConfigTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testAppBuiltWithoutConfigArgumentUsesDistConfigValues(): void
    {
        $_SESSION['bearerToken'] = 'TESTTOKEN';

        $mockHandler = new MockHandler();
        $mockedClient = new Client(['handler' => HandlerStack::create($mockHandler)]);

        $app = (new ApplicationGetter())->getApp();
        $container = $app->getContainer();
        self::assertInstanceOf(Container::class, $container);
        $container->set(Client::class, $mockedClient);

        $json = (string)file_get_contents(__DIR__ . '/../examples/entry-list.json');
        /** @var array<string,mixed> $list */
        $list = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $mockHandler->append(new GuzzleResponse(
            200,
            ['Content-Type' => 'application/json'],
            (string)json_encode($list),
        ));

        $request = (new ServerRequestFactory())->createServerRequest('GET', '/');
        $response = $app->handle($request);
        $body = (string)$response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('https://staging.kissj.net/v3/entry/participant/1', $body);
    }
}
