<?php

declare(strict_types=1);

namespace Tests;

use DI\Container;
use EntryKissj\Application\ApplicationGetter;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;

abstract class AppTestCase extends TestCase
{
    public const TEST_CONFIG = [
        'kissj_base_uri' => 'https://kissj.test/',
        'adult_cutoff_date' => '2008-08-01',
        'sfh_required' => true,
        'sign_people_file' => __DIR__ . '/examples/sign-people.txt',
    ];

    protected MockHandler $mockHandler;

    protected function setUp(): void
    {
        $_SESSION = [];
    }

    /**
     * @param array{
     *     kissj_base_uri: string,
     *     adult_cutoff_date: string,
     *     sfh_required: bool,
     *     sign_people_file: string,
     * }|null $config
     */
    protected function getAppWithMockedKissj(?array $config = null): App
    {
        $this->mockHandler = new MockHandler();
        $mockedClient = new Client(['handler' => HandlerStack::create($this->mockHandler)]);

        $app = (new ApplicationGetter())->getApp($config ?? self::TEST_CONFIG);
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

    /**
     * @return array<string,mixed>
     */
    protected function loadExampleList(): array
    {
        $json = (string)file_get_contents(__DIR__ . '/examples/entry-list.json');
        /** @var array<string,mixed> $list */
        $list = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return $list;
    }

    /**
     * @param array<string,mixed> $list
     */
    protected function queueListResponse(array $list): void
    {
        $this->mockHandler->append(new GuzzleResponse(
            200,
            ['Content-Type' => 'application/json'],
            (string)json_encode($list),
        ));
    }
}
