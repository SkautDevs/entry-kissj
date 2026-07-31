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

    public function testDistConfigAloneRendersStagingUrls(): void
    {
        $_SESSION['bearerToken'] = 'TESTTOKEN';

        // nonexistent local config path - only config.dist.php values apply
        $config = (new ApplicationGetter())->loadConfig(__DIR__ . '/nonexistent-config.php');
        self::assertSame('https://staging.kissj.net/', $config['kissj_base_uri']);

        $mockHandler = new MockHandler();
        $mockedClient = new Client(['handler' => HandlerStack::create($mockHandler)]);

        $app = (new ApplicationGetter())->getApp($config);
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

    public function testLocalConfigOverridesPerKeyAndKeepsDistDefaults(): void
    {
        $localPath = sys_get_temp_dir() . '/entry-kissj-test-config.php';
        file_put_contents($localPath, "<?php return ['kissj_base_uri' => 'https://example.test/'];");

        $config = (new ApplicationGetter())->loadConfig($localPath);
        unlink($localPath);

        self::assertSame('https://example.test/', $config['kissj_base_uri']);
        self::assertSame('2006-08-01', $config['adult_cutoff_date']);
        self::assertTrue($config['sfh_required']);
    }
}
