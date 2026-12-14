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

namespace KonradMichalik\Ttt\Tests\Fixture;

use InvalidArgumentException;
use KonradMichalik\Ttt\Fixture\TempDirectory;
use PHPUnit\Framework\Attributes\{CoversClass, DataProvider, Test};
use PHPUnit\Framework\TestCase;

use function bin2hex;
use function file_get_contents;
use function file_put_contents;
use function fileperms;
use function is_dir;
use function is_file;
use function is_link;
use function mkdir;
use function random_bytes;
use function rmdir;
use function str_starts_with;
use function symlink;
use function sys_get_temp_dir;
use function unlink;

/**
 * TempDirectoryTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
#[CoversClass(TempDirectory::class)]
final class TempDirectoryTest extends TestCase
{
    protected function tearDown(): void
    {
        TempDirectory::removeAll();
    }

    #[Test]
    public function createsAPrivateDirectoryBelowTheSystemTempDirectory(): void
    {
        $directory = TempDirectory::create('translation-validator');

        self::assertTrue(str_starts_with($directory->path(), sys_get_temp_dir().'/translation-validator-'));
        self::assertTrue(is_dir($directory->path()));
        self::assertSame(0o700, fileperms($directory->path()) & 0o777);
    }

    #[Test]
    public function usesTheTttPrefixByDefault(): void
    {
        self::assertTrue(str_starts_with(TempDirectory::create()->path(), sys_get_temp_dir().'/ttt-'));
    }

    #[Test]
    #[DataProvider('invalidPrefixes')]
    public function rejectsPrefixesThatCouldLeaveTheTempDirectory(string $prefix): void
    {
        $this->expectException(InvalidArgumentException::class);

        TempDirectory::create($prefix);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidPrefixes(): iterable
    {
        yield 'empty' => [''];
        yield 'slash' => ['a/b'];
        yield 'traversal' => ['../x'];
        yield 'space' => ['a b'];
        yield 'trailing newline' => ["ttt\n"];
    }

    #[Test]
    public function writesFilesAndCreatesNestedDirectories(): void
    {
        $directory = TempDirectory::create();

        $directory->write('Resources/Private/Language/locallang.xlf', '<xliff/>');

        self::assertSame('<xliff/>', file_get_contents($directory->path().'/Resources/Private/Language/locallang.xlf'));
    }

    #[Test]
    public function createsEmptyDirectories(): void
    {
        $directory = TempDirectory::create();

        $directory->mkdir('Configuration/Sets');

        self::assertTrue(is_dir($directory->path().'/Configuration/Sets'));
    }

    #[Test]
    #[DataProvider('pathsOutsideTheDirectory')]
    public function rejectsPathsOutsideTheDirectory(string $relativePath): void
    {
        $directory = TempDirectory::create();

        $this->expectException(InvalidArgumentException::class);

        $directory->write($relativePath, 'x');
    }

    #[Test]
    public function rejectsDirectoryPathsOutsideTheDirectory(): void
    {
        $this->expectException(InvalidArgumentException::class);

        TempDirectory::create()->mkdir('../escaped');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function pathsOutsideTheDirectory(): iterable
    {
        yield 'empty' => [''];
        yield 'absolute' => ['/etc/passwd'];
        yield 'parent' => ['../escaped.txt'];
        yield 'nested parent' => ['a/../../escaped.txt'];
        yield 'backslash' => ['a\\..\\..\\escaped.txt'];
    }

    #[Test]
    public function removeDeletesNestedContentAndIsIdempotent(): void
    {
        $directory = TempDirectory::create();
        $directory->write('a/b/c.txt', 'x');

        $directory->remove();
        $directory->remove();

        self::assertFalse(is_dir($directory->path()));
    }

    #[Test]
    public function removeNeverFollowsSymlinksOutOfTheDirectory(): void
    {
        $outside = sys_get_temp_dir().'/ttt-outside-'.bin2hex(random_bytes(8));
        mkdir($outside, 0o700);
        file_put_contents($outside.'/keep.txt', 'keep');
        $directory = TempDirectory::create();
        symlink($outside, $directory->path().'/link');

        $directory->remove();

        self::assertFalse(is_dir($directory->path()));
        self::assertTrue(is_file($outside.'/keep.txt'));

        unlink($outside.'/keep.txt');
        rmdir($outside);
    }

    #[Test]
    public function removeDeletesTheLinkWhenTheRootIsReplacedBySymlink(): void
    {
        $outside = sys_get_temp_dir().'/ttt-outside-'.bin2hex(random_bytes(8));
        mkdir($outside, 0o700);
        file_put_contents($outside.'/keep.txt', 'keep');
        $directory = TempDirectory::create();
        $directory->remove();
        symlink($outside, $directory->path());

        self::assertTrue(is_link($directory->path()));
        $directory->remove();

        self::assertFalse(is_link($directory->path()));
        self::assertTrue(is_file($outside.'/keep.txt'));

        unlink($outside.'/keep.txt');
        rmdir($outside);
    }

    #[Test]
    public function removeAllDeletesEveryDirectoryCreatedSoFar(): void
    {
        $first = TempDirectory::create();
        $second = TempDirectory::create();

        TempDirectory::removeAll();

        self::assertFalse(is_dir($first->path()));
        self::assertFalse(is_dir($second->path()));
    }
}
