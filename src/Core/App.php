<?php
declare(strict_types=1);

namespace App\Core;

final class App
{
    private function __construct(
        private readonly Container $container,
        private readonly Router $router,
    ) {}

    public static function boot(): self
    {
        $config = require dirname(__DIR__, 2) . '/config/config.php';

        $container = new Container($config);
        $container->set(Database::class, fn () => Database::fromConfig($config['db']));
        $container->set(Session::class, fn () => Session::fromConfig($config['security']));
        $container->set(Csrf::class, fn () => new Csrf($config['security']['csrf_key']));
        $container->set(Flash::class, fn () => new Flash($container->get(Session::class)));
        $container->set(Auth::class, fn () => new Auth(
            $container->get(Database::class),
            $container->get(Session::class),
        ));

        $router = new Router($container);
        Routes::register($router);

        return new self($container, $router);
    }

    public function run(): void
    {
        $this->container->get(Session::class)->start();
        $this->router->dispatch(Request::fromGlobals());
    }
}
