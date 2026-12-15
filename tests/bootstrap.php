<?php

declare(strict_types=1);

use EvolutionCMS\eOpenAuthServer\InvalidInput;
use EvolutionCMS\eOpenAuthServer\OAuthError;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\Repository as Cache;
use Illuminate\Config\Repository as Config;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Support\Facades\Facade;

require getenv('EVO_CORE_AUTOLOAD') ?: dirname(__DIR__) . '/vendor/autoload.php';
spl_autoload_register(static function (string $class): void {
    $prefix = 'EvolutionCMS\\eOpenAuthServer\\';
    if (str_starts_with($class, $prefix)) {
        require_once dirname(__DIR__) . '/src/' . substr($class, strlen($prefix)) . '.php';
    }
}, true, true);

/** Declared before Evo's own helper, so app() and config() use the test container. */
function evo(): Container
{
    return Container::getInstance();
}

/** Boots an isolated database; MySQL defaults to MyISAM so that missing engine clauses are caught. */
function boot(array $migrations): Manager
{
    $mysql = getenv('EOAS_TEST_DB_HOST') !== false;
    $database = new Manager();
    $database->addConnection($mysql ? [
        'driver' => getenv('EOAS_TEST_DB_DRIVER') ?: 'mysql',
        'host' => getenv('EOAS_TEST_DB_HOST'),
        'database' => 'evolution',
        'username' => 'evolution',
        'password' => 'eoas-demo-db',
        'prefix' => 'eoas_test_' . bin2hex(random_bytes(6)) . '_',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_520_ci',
        'engine' => 'MyISAM',
    ] : ['driver' => 'sqlite', 'database' => ':memory:']);
    $container = $database->getContainer();
    Container::setInstance($container);
    $config = new Config();
    foreach (['database.fetch', 'database.default', 'database.connections'] as $key) {
        $config->set($key, $container['config'][$key]);
    }
    $config->set('cms.settings.eOpenAuthServer', ['enable' => true, 'issuer' => 'https://site.example.test', 'clients' => []]);
    $container->instance('config', $config);
    $container->instance('db', $database->getDatabaseManager());
    $container->bind('db.schema', static fn() => $database->getConnection()->getSchemaBuilder());
    $container->instance(RateLimiter::class, new RateLimiter(new Cache(new ArrayStore())));
    Facade::setFacadeApplication($container);
    foreach ($migrations as $file) {
        migrate($file);
    }

    return $database;
}

/** Runs a migration twice, since an interrupted installation may repeat it, and drops its tables at exit. */
function migrate(string $file): void
{
    $migration = require dirname(__DIR__) . '/database/migrations/' . $file . '.php';
    register_shutdown_function(static fn() => $migration->down());
    $migration->up();
    $migration->up();
}

function verify(bool $condition, string $test): void
{
    if (!$condition) {
        throw new RuntimeException($test);
    }
}

function rejects(Closure $operation, string $expected, string $test): void
{
    try {
        $operation();
    } catch (OAuthError|InvalidInput $error) {
        verify($error->getMessage() === $expected, "$test: unexpected error " . $error->getMessage());

        return;
    }
    throw new RuntimeException("$test: expected $expected");
}
