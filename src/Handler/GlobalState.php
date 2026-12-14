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
use function is_array;

/**
 * GlobalState.
 *
 * Snapshots one entry of $GLOBALS, or one key of an array entry such as
 * '_SERVER', and returns the restorer: the previous value (including an
 * explicit null) when the entry existed, otherwise the entry is removed
 * again. Shared by the handlers that set a single global value.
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
    public static function snapshot(string $name, ?string $key = null): Closure
    {
        $source = null === $key ? $GLOBALS : ($GLOBALS[$name] ?? []);
        $field = $key ?? $name;
        $existed = is_array($source) && array_key_exists($field, $source);
        $previous = $existed ? $source[$field] : null;

        return static function () use ($name, $key, $existed, $previous): void {
            if (null === $key) {
                if ($existed) {
                    $GLOBALS[$name] = $previous;
                } else {
                    unset($GLOBALS[$name]);
                }

                return;
            }

            if ($existed) {
                $GLOBALS[$name][$key] = $previous;
            } elseif (is_array($GLOBALS[$name] ?? null)) {
                unset($GLOBALS[$name][$key]);
            }
        };
    }
}
