<?php

declare(strict_types=1);
/**
 * This file is part of Hyperf.
 *
 * @link     https://www.hyperf.io
 * @document https://doc.hyperf.io
 * @contact  group@hyperf.io
 * @license  https://github.com/hyperf/hyperf/blob/master/LICENSE
 */

namespace Dleno\HyperfEnvMulti;

use Dotenv\Dotenv;
use Dotenv\Repository\Adapter;
use Dotenv\Repository\RepositoryBuilder;
use Hyperf\Support\DotenvManager;

use function Hyperf\Support\env;

class EnvLoader
{
    private static array $loaded = [];

    public static function load(string $basePath, null|string $env = null): void
    {
        $basePath = rtrim($basePath, DIRECTORY_SEPARATOR);
        if ($basePath === '') {
            return;
        }

        if (file_exists($basePath . '/.env')) {
            DotenvManager::load([$basePath]);
        }

        $env ??= env('APP_ENV');
        if (! is_string($env) || $env === '') {
            return;
        }

        $key = $basePath . '|' . $env;
        if (isset(self::$loaded[$key])) {
            return;
        }

        $envFile = '.env.' . $env;
        if (! file_exists($basePath . '/' . $envFile)) {
            return;
        }

        //.env.<APP_ENV> 覆盖 .env 的同名项，但不改写进程启动时就有的环境变量（镜像 ENV、容器注入）
        $putenv     = Adapter\PutenvAdapter::create()->get();
        $repository = RepositoryBuilder::createWithNoAdapters()
            ->addReader($putenv)
            ->addWriter(new StartupEnvProtectedWriter($putenv))
            ->make();

        Dotenv::create($repository, [$basePath], $envFile)->load();

        self::$loaded[$key] = true;
    }
}
