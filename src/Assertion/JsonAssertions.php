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

namespace KonradMichalik\Ttt\Assertion;

use PHPUnit\Framework\Assert;

use function array_key_exists;
use function explode;
use function is_array;
use function is_string;
use function json_decode;
use function sprintf;

/**
 * JsonAssertions.
 *
 * Dot-path based assertions for JSON strings or already decoded arrays,
 * e.g. assertJsonPath($response, 'result.items.0.uid', 42). Intended for
 * MCP responses, OpenAPI output and machine-readable artifacts.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
trait JsonAssertions
{
    /**
     * @param string|array<array-key, mixed> $json
     */
    public static function assertJsonPath(string|array $json, string $path, mixed $expected): void
    {
        ['found' => $found, 'value' => $value, 'missingSegment' => $missingSegment] = self::traverseJsonPath(self::decodeJson($json), $path);

        if (!$found) {
            Assert::fail(sprintf('JSON path "%s" does not exist (missing segment "%s").', $path, $missingSegment));
        }

        Assert::assertSame($expected, $value, sprintf('Failed asserting JSON path "%s".', $path));
    }

    /**
     * @param string|array<array-key, mixed> $json
     */
    public static function assertJsonPathEqualsWithDelta(string|array $json, string $path, float $expected, float $delta): void
    {
        ['found' => $found, 'value' => $value, 'missingSegment' => $missingSegment] = self::traverseJsonPath(self::decodeJson($json), $path);

        if (!$found) {
            Assert::fail(sprintf('JSON path "%s" does not exist (missing segment "%s").', $path, $missingSegment));
        }

        Assert::assertIsNumeric($value, sprintf('Failed asserting JSON path "%s" is numeric.', $path));
        Assert::assertEqualsWithDelta($expected, (float) $value, $delta, sprintf('Failed asserting JSON path "%s".', $path));
    }

    /**
     * @param string|array<array-key, mixed> $json
     */
    public static function assertJsonHasPath(string|array $json, string $path): void
    {
        self::assertHasPath(self::decodeJson($json), $path);
    }

    /**
     * @param string|array<array-key, mixed> $json
     * @param list<string>                   $paths
     */
    public static function assertJsonHasPaths(string|array $json, array $paths): void
    {
        $data = self::decodeJson($json);

        foreach ($paths as $path) {
            self::assertHasPath($data, $path);
        }
    }

    /**
     * @param string|array<array-key, mixed> $json
     */
    public static function assertJsonMissingPath(string|array $json, string $path): void
    {
        self::assertMissingPath(self::decodeJson($json), $path);
    }

    /**
     * @param string|array<array-key, mixed> $json
     * @param list<string>                   $paths
     */
    public static function assertJsonMissingPaths(string|array $json, array $paths): void
    {
        $data = self::decodeJson($json);

        foreach ($paths as $path) {
            self::assertMissingPath($data, $path);
        }
    }

    /**
     * @param string|array<array-key, mixed> $json
     */
    private static function decodeJson(string|array $json): mixed
    {
        return is_string($json) ? json_decode($json, true, 512, \JSON_THROW_ON_ERROR) : $json;
    }

    private static function assertHasPath(mixed $data, string $path): void
    {
        ['found' => $found, 'missingSegment' => $missingSegment] = self::traverseJsonPath($data, $path);

        Assert::assertTrue($found, sprintf('JSON path "%s" does not exist (missing segment "%s").', $path, $missingSegment));
    }

    private static function assertMissingPath(mixed $data, string $path): void
    {
        ['found' => $found] = self::traverseJsonPath($data, $path);

        Assert::assertFalse($found, sprintf('JSON path "%s" unexpectedly exists.', $path));
    }

    /**
     * @return array{found: bool, value: mixed, missingSegment: string|null}
     */
    private static function traverseJsonPath(mixed $data, string $path): array
    {
        foreach (explode('.', $path) as $segment) {
            if (!is_array($data) || !array_key_exists($segment, $data)) {
                return ['found' => false, 'value' => null, 'missingSegment' => $segment];
            }

            $data = $data[$segment];
        }

        return ['found' => true, 'value' => $data, 'missingSegment' => null];
    }
}
