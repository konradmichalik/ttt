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

namespace KonradMichalik\Ttt\Fixture;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

use function bin2hex;
use function dirname;
use function explode;
use function file_put_contents;
use function in_array;
use function is_dir;
use function is_link;
use function mkdir;
use function preg_match;
use function random_bytes;
use function rmdir;
use function scandir;
use function sprintf;
use function str_contains;
use function str_starts_with;
use function sys_get_temp_dir;
use function unlink;

/**
 * TempDirectory.
 *
 * A private (0700) directory below the system temp directory, removed again
 * after the test. Cleanup runs when PHPUnit emits Test\Finished, through the
 * same extension that restores attributes, so no tearDown() is needed and a
 * failing test cannot skip it. Without TttExtension registered, call
 * remove() yourself.
 *
 * Removal never follows symlinks: a link is unlinked, never its target.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
final class TempDirectory
{
    /** @var array<string, self> */
    private static array $live = [];

    private function __construct(
        private readonly string $path,
    ) {}

    /**
     * @throws InvalidArgumentException When the prefix contains characters other than letters, digits, ".", "_" and "-"
     * @throws RuntimeException         When the directory cannot be created
     */
    public static function create(string $prefix = 'ttt'): self
    {
        if (1 !== preg_match('/^[A-Za-z0-9._-]+\z/', $prefix)) {
            throw new InvalidArgumentException(sprintf('Temporary directory prefix "%s" may only contain letters, digits, ".", "_" and "-".', $prefix), 1752561701);
        }

        $path = sys_get_temp_dir().'/'.$prefix.'-'.bin2hex(random_bytes(16));

        // Fail closed instead of adopting a path we did not create (symlink/pre-creation race).
        // Defensive: the freshly generated random path cannot already exist.
        // @codeCoverageIgnoreStart
        if (is_dir($path) || is_link($path)) {
            throw new RuntimeException(sprintf('Temporary directory "%s" unexpectedly exists.', $path), 1752561603);
        }
        // @codeCoverageIgnoreEnd

        // No recursive fallback to is_dir(): an existing directory must fail, never be adopted.
        if (!@mkdir($path, 0o700, true)) {
            // @codeCoverageIgnoreStart
            throw new RuntimeException(sprintf('Unable to create directory "%s".', $path), 1752561705);
            // @codeCoverageIgnoreEnd
        }

        return self::$live[$path] = new self($path);
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * @throws InvalidArgumentException When the path is empty, absolute, contains a backslash or a ".." segment
     */
    public function write(string $relativePath, string $contents): void
    {
        $file = $this->resolve($relativePath);
        $this->ensureDirectory(dirname($file));

        if (false === file_put_contents($file, $contents)) {
            // @codeCoverageIgnoreStart
            throw new RuntimeException(sprintf('Unable to write file "%s".', $file), 1752561702);
            // @codeCoverageIgnoreEnd
        }
    }

    /**
     * @throws InvalidArgumentException When the path is empty, absolute, contains a backslash or a ".." segment
     */
    public function mkdir(string $relativePath): void
    {
        $this->ensureDirectory($this->resolve($relativePath));
    }

    public function remove(): void
    {
        unset(self::$live[$this->path]);
        self::removeRecursively($this->path);
    }

    /**
     * Removes every directory created so far. Runs after each test, see the
     * class description.
     *
     * @throws Throwable The first removal failure, after every directory was tried
     */
    public static function removeAll(): void
    {
        $firstFailure = null;

        foreach (self::$live as $directory) {
            try {
                $directory->remove();
            } catch (Throwable $throwable) {
                $firstFailure ??= $throwable;
            }
        }

        if (null !== $firstFailure) {
            throw $firstFailure;
        }
    }

    private function resolve(string $relativePath): string
    {
        if ('' === $relativePath || str_starts_with($relativePath, '/') || str_contains($relativePath, '\\') || in_array('..', explode('/', $relativePath), true)) {
            throw new InvalidArgumentException(sprintf('Path "%s" must be relative and stay inside the temporary directory.', $relativePath), 1752561703);
        }

        return $this->path.'/'.$relativePath;
    }

    private function ensureDirectory(string $directory): void
    {
        if (!is_dir($directory) && !@mkdir($directory, 0o700, true) && !is_dir($directory)) {
            // @codeCoverageIgnoreStart
            throw new RuntimeException(sprintf('Unable to create directory "%s".', $directory), 1752561704);
            // @codeCoverageIgnoreEnd
        }
    }

    private static function removeRecursively(string $path): void
    {
        if (is_link($path)) {
            unlink($path);

            return;
        }

        if (!is_dir($path)) {
            return;
        }

        foreach (scandir($path) ?: [] as $entry) {
            if ('.' === $entry || '..' === $entry) {
                continue;
            }

            $absolute = sprintf('%s/%s', $path, $entry);

            // Never follow symlinks during cleanup: unlink the link itself instead
            // of recursing into (and deleting) its target outside the sandbox.
            if (!is_link($absolute) && is_dir($absolute)) {
                self::removeRecursively($absolute);
            } else {
                unlink($absolute);
            }
        }

        rmdir($path);
    }
}
