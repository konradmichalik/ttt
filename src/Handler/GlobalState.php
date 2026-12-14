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

use function array_key_exists;
use function array_pop;
use function array_shift;
use function array_values;
use function is_array;

/**
 * GlobalState.
 *
 * Snapshots one entry of $GLOBALS (a top-level key or a nested path such as
 * '_SERVER', 'REMOTE_ADDR') and returns the restorer: the previous value
 * (including an explicit null) when the entry existed, otherwise the entry is
 * removed again. Shared by the handlers that set a single global value.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
final class GlobalState
{
    // @codeCoverageIgnoreStart
    private function __construct() {}
    // @codeCoverageIgnoreEnd

    /**
     * @return Closure(): void
     */
    public static function snapshot(string $first, string ...$rest): Closure
    {
        $path = [$first, ...array_values($rest)];
        $value = $GLOBALS;

        foreach ($path as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return static function () use ($path): void {
                    self::remove($path);
                };
            }

            $value = $value[$key];
        }

        return static function () use ($path, $value): void {
            self::write($path, $value);
        };
    }

    /**
     * @param non-empty-list<string> $path
     */
    private static function write(array $path, mixed $value): void
    {
        $last = array_pop($path);

        if ([] === $path) {
            $GLOBALS[$last] = $value;

            return;
        }

        $target = &$GLOBALS[array_shift($path)];

        foreach ($path as $key) {
            $target = &$target[$key];
        }

        $target[$last] = $value;
    }

    /**
     * @param non-empty-list<string> $path
     */
    private static function remove(array $path): void
    {
        $last = array_pop($path);

        if ([] === $path) {
            unset($GLOBALS[$last]);

            return;
        }

        $first = array_shift($path);

        if (!array_key_exists($first, $GLOBALS)) {
            return;
        }

        $target = &$GLOBALS[$first];

        foreach ($path as $key) {
            if (!is_array($target) || !array_key_exists($key, $target)) {
                return;
            }

            $target = &$target[$key];
        }

        if (is_array($target)) {
            unset($target[$last]);
        }
    }
}
