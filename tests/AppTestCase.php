<?php

declare(strict_types=1);

namespace Tests;

use DI\Container;
use EntryKissj\Application\ApplicationGetter;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;

abstract class AppTestCase extends TestCase
{
    protected MockHandler $mockHandler;

    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function getAppWithMockedKissj(): App
    {
        $this->mockHandler = new MockHandler();
        $mockedClient = new Client(['handler' => HandlerStack::create($this->mockHandler)]);

        $app = (new ApplicationGetter())->getApp();
        $container = $app->getContainer();
        self::assertInstanceOf(Container::class, $container);
        $container->set(Client::class, $mockedClient);

        return $app;
    }

    /**
     * @param array<string,string>|null $parsedBody
     */
    protected function doRequest(
        App $app,
        string $method,
        string $path,
        ?array $parsedBody = null,
    ): ResponseInterface {
        $request = (new ServerRequestFactory())->createServerRequest($method, $path);
        if ($parsedBody !== null) {
            $request = $request->withParsedBody($parsedBody);
        }

        return $app->handle($request);
    }
}
