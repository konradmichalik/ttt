<?php

declare(strict_types=1);

/*
 * This file is part of the "ttt" Composer package.
 *
 * (c) Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KonradMichalik\Ttt\Handler;

use Closure;
use InvalidArgumentException;
use KonradMichalik\Ttt\Attribute\{TttAttribute, WithEnvVar};

use function assert;
use function getenv;
use function preg_match;
use function putenv;
use function sprintf;

/**
 * EnvVarHandler.
 *
 * Sets an environment variable via putenv(), $_ENV and $_SERVER and restores
 * the previous state of all three channels via the returned restorer.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
final class EnvVarHandler implements AttributeHandler
{
    public function supports(TttAttribute $attribute): bool
    {
        return $attribute instanceof WithEnvVar;
    }

    public function apply(TttAttribute $attribute): Closure
    {
        assert($attribute instanceof WithEnvVar);

        $name = $attribute->name;

        if (1 !== preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw new InvalidArgumentException(sprintf('Invalid environment variable name "%s".', $name), 1752561605);
        }
        $previous = getenv($name);
        $restoreEnv = GlobalState::snapshot('_ENV', $name);
        $restoreServer = GlobalState::snapshot('_SERVER', $name);

        if (null === $attribute->value) {
            putenv($name);
            unset($_ENV[$name], $_SERVER[$name]);
        } else {
            putenv(sprintf('%s=%s', $name, $attribute->value));
            $_ENV[$name] = $attribute->value;
            $_SERVER[$name] = $attribute->value;
        }

        return static function () use ($name, $previous, $restoreEnv, $restoreServer): void {
            if (false === $previous) {
                putenv($name);
            } else {
                putenv(sprintf('%s=%s', $name, $previous));
            }

            $restoreEnv();
            $restoreServer();
        };
    }
}
