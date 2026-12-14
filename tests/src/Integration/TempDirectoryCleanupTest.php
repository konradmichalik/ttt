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

namespace KonradMichalik\Ttt\Tests\Integration;

use KonradMichalik\Ttt\Subscriber\RestoreSandboxSubscriber;
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;

use function dirname;
use function escapeshellarg;
use function exec;
use function implode;
use function sprintf;

/**
 * TempDirectoryCleanupTest.
 *
 * End-to-end proof that TttExtension removes TempDirectory directories after
 * each test without a tearDown(), also when the test failed.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
#[CoversClass(RestoreSandboxSubscriber::class)]
final class TempDirectoryCleanupTest extends TestCase
{
    #[Test]
    public function theDirectoryOfAFailingTestIsRemovedBeforeTheNextTestRuns(): void
    {
        $fixtureDirectory = dirname(__DIR__, 3).'/tests/fixtures';

        exec(sprintf(
            '%s %s --no-coverage -c %s %s 2>&1',
            escapeshellarg(\PHP_BINARY),
            escapeshellarg(dirname(__DIR__, 3).'/vendor/bin/phpunit'),
            escapeshellarg($fixtureDirectory.'/phpunit.xml'),
            escapeshellarg($fixtureDirectory.'/TempDirectory/FailingTempDirectoryFixtureTest.php'),
        ), $output);

        $output = implode("\n", $output);

        self::assertStringContainsString('The first test fails on purpose.', $output);
        self::assertStringNotContainsString('The directory of the failed test was left behind.', $output);
        self::assertStringContainsString('Tests: 2', $output);
        self::assertStringContainsString('Failures: 1', $output);
    }
}
