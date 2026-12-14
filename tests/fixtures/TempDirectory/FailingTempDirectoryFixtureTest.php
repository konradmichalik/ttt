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

namespace KonradMichalik\Ttt\Tests\Fixtures\TempDirectory;

use KonradMichalik\Ttt\Fixture\TempDirectory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function is_dir;

/**
 * FailingTempDirectoryFixtureTest.
 *
 * Executed by TempDirectoryCleanupTest in a separate PHPUnit run, never by
 * the main suite: the first test fails on purpose after creating a directory.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
final class FailingTempDirectoryFixtureTest extends TestCase
{
    private static string $path = '';

    #[Test]
    public function createsADirectoryAndFails(): void
    {
        $directory = TempDirectory::create();
        $directory->write('nested/file.txt', 'x');
        self::$path = $directory->path();

        self::fail('The first test fails on purpose.');
    }

    #[Test]
    public function theDirectoryOfTheFailedTestIsGone(): void
    {
        self::assertNotSame('', self::$path);
        self::assertFalse(is_dir(self::$path), 'The directory of the failed test was left behind.');
    }
}
