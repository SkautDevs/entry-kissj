<?php

namespace EntryKissj\Application;

use DI\Bridge\Slim\Bridge;
use DI\ContainerBuilder;
use GuzzleHttp\Client;
use Psr\Container\ContainerInterface;
use Slim\App;
use Slim\Views\Twig;
use Twig\Extension\DebugExtension;
use Zeuxisoo\Whoops\Slim\WhoopsMiddleware;

class ApplicationGetter
{
    /**
     * @param array{
     *     kissj_base_uri: string,
     *     adult_cutoff_date: string,
     *     sfh_required: bool,
     *     sign_people_file: string,
     * }|null $config
     * @return App<ContainerInterface|null>
     */
    public function getApp(?array $config = null): App
    {
        $config ??= $this->loadConfig();

        $containerBuilder = new ContainerBuilder();
        $containerBuilder->addDefinitions($this->getContainerDefinition($config));

        $container = $containerBuilder->build();
        $app = Bridge::create($container);

        $app = $this->addRoutes($app);
        $app = $this->addMiddlewares($app);

        return $app;
    }

    /**
     * @return array{kissj_base_uri: string, adult_cutoff_date: string, sfh_required: bool, sign_people_file: string}
     */
    public function loadConfig(string $localPath = __DIR__ . '/../../config.php'): array
    {
        $distPath = __DIR__ . '/../../config.dist.php';

        /** @var array<string,mixed> $distConfig */
        $distConfig = require $distPath;
        /** @var array<string,mixed> $localConfig */
        $localConfig = file_exists($localPath) ? require $localPath : [];

        /** @var array{kissj_base_uri: string, adult_cutoff_date: string, sfh_required: bool, sign_people_file: string} $config */
        $config = array_merge($distConfig, $localConfig);

        return $config;
    }

    /**
     * @param array{
     *     kissj_base_uri: string,
     *     adult_cutoff_date: string,
     *     sfh_required: bool,
     *     sign_people_file: string,
     * } $config
     * @return array<string,mixed>
     */
    private function getContainerDefinition(array $config): array
    {
        $container = [];
        $container[SignList::class] = new SignList($config['sign_people_file']);
        $container[Client::class] = new Client([
            'base_uri' => $config['kissj_base_uri'],
            'timeout'  => 5,
            'headers' => [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ' . Controller::getSessionBearerToken(),
            ]
        ]);
        $container[Twig::class] = function () use ($config): Twig {
            $twig = Twig::create([
                __DIR__ . '/../Templates',
            ]);
            $twig->addExtension(new DebugExtension());
            $twig->getEnvironment()->addGlobal('kissj_base_url', $config['kissj_base_uri']);
            $twig->getEnvironment()->addGlobal('adult_cutoff_date', $config['adult_cutoff_date']);
            $twig->getEnvironment()->addGlobal('sfh_required', $config['sfh_required']);

            return $twig;
        };

        return $container;
    }

    /**
     * @param App<ContainerInterface|null> $app
     * @return App<ContainerInterface|null>
     */
    private function addRoutes(App $app): App
    {
        $app->get('/showBearerTokenInput', Controller::class . '::showBearerTokenInput')
            ->setName('showBearerTokenInput');
        $app->post('/setBearerToken', Controller::class . '::setBearerToken')
            ->setName('setBearerToken');

        $app->get('/', Controller::class . '::list')
            ->setName('list')
            ->add(new HeaderAuthorizationMiddleware());

        return $app;
    }

    /**
     * @param App<ContainerInterface|null> $app
     * @return App<ContainerInterface|null>
     */
    private function addMiddlewares(App $app): App
    {
        $app->addRoutingMiddleware();// keep before any redirections
        $app->add(new WhoopsMiddleware());// keep last

        return $app;
    }
}
