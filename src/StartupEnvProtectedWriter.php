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

use Dotenv\Repository\Adapter\WriterInterface;

/**
 * 进程启动时就有的环境变量（镜像 ENV、容器/编排注入的变量）不被 .env.<APP_ENV> 改写或删除。
 *
 * 判断依据是 $_SERVER：CLI 启动时由 SAPI 按进程环境填充；dotenv 经 PutenvAdapter 只写 putenv，不写 $_SERVER，
 * 所以 $_SERVER 里有的键就是启动前的真实环境变量，.env 文件写入的键不会出现在里面。
 * 其余键照常写入，.env.<APP_ENV> 仍然覆盖 .env。优先级：启动环境变量 > .env.<APP_ENV> > .env。
 */
final class StartupEnvProtectedWriter implements WriterInterface
{
    public function __construct(private readonly WriterInterface $writer)
    {
    }

    public function write(string $name, string $value): bool
    {
        if (self::isStartupVariable($name)) {
            return true;
        }
        return $this->writer->write($name, $value);
    }

    public function delete(string $name): bool
    {
        if (self::isStartupVariable($name)) {
            return true;
        }
        return $this->writer->delete($name);
    }

    public static function isStartupVariable(string $name): bool
    {
        return array_key_exists($name, $_SERVER) && is_string($_SERVER[$name]);
    }
}
