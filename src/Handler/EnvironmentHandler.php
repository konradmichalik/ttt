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
use KonradMichalik\Ttt\Attribute\{TttAttribute, WithEnvironment};
use KonradMichalik\Ttt\Fixture\TempDirectory;
use KonradMichalik\Ttt\Runtime\RunningTestCase;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use RuntimeException;
use TYPO3\CMS\Core\Core\{ApplicationContext, Environment};

use function assert;
use function dirname;
use function is_dir;
use function is_file;
use function mkdir;
use function sprintf;

/**
 * EnvironmentHandler.
 *
 * Applies WithEnvironment: snapshots the current Environment (if initialized),
 * bootstraps a fresh one - optionally inside a self-created temporary project
 * directory - and restores/cleans up afterwards.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
final class EnvironmentHandler implements AttributeHandler
{
    public function supports(TttAttribute $attribute): bool
    {
        return $attribute instanceof WithEnvironment;
    }

    public function apply(TttAttribute $attribute): Closure
    {
        assert($attribute instanceof WithEnvironment);

        FunctionalTestCaseGuard::assertNotFunctionalTestCase(
            'WithEnvironment',
            'the framework initializes Environment itself during bootstrap',
            'let typo3/testing-framework manage the Environment; there is no attribute equivalent for functional tests',
        );

        $snapshot = EnvironmentSnapshot::capture();

        $temporaryDirectory = null;
        $projectPath = $attribute->projectPath;

        if ('self' === $projectPath) {
            $projectPath = self::resolveConsumingPackageRoot();
        }

        if (null === $projectPath && $attribute->temporaryProjectPath) {
            $temporaryDirectory = TempDirectory::create();
            $projectPath = $temporaryDirectory->path();
        }

        if (null === $projectPath) {
            throw new RuntimeException('WithEnvironment needs a "projectPath" when "temporaryProjectPath" is false. The shared system temp directory is never used as project root.', 1752561605);
        }

        try {
            foreach (['', '/public', '/var', '/config'] as $directory) {
                if (!is_dir($projectPath.$directory) && !@mkdir($projectPath.$directory, 0o700, true) && !is_dir($projectPath.$directory)) {
                    throw new RuntimeException(sprintf('Unable to create directory "%s".', $projectPath.$directory), 1752561604);
                }
            }
        } catch (RuntimeException $exception) {
            // The restorer is never returned, so a half created temp root would stay behind.
            $temporaryDirectory?->remove();

            throw $exception;
        }

        Environment::initialize(
            new ApplicationContext($attribute->context),
            $attribute->cli,
            $attribute->composerMode,
            $projectPath,
            $projectPath.'/public',
            $projectPath.'/var',
            $projectPath.'/config',
            $projectPath.'/public/index.php',
            'Windows' === \PHP_OS_FAMILY ? 'WINDOWS' : 'UNIX',
        );

        return static function () use ($snapshot, $temporaryDirectory): void {
            try {
                $temporaryDirectory?->remove();
            } finally {
                $snapshot?->initialize();
            }
        };
    }

    /**
     * Walks the call stack for the PHPUnit test case currently executing and
     * resolves the directory of its own package - the nearest ancestor
     * directory of the test's declaring file that contains a composer.json.
     */
    private static function resolveConsumingPackageRoot(): string
    {
        $testCase = RunningTestCase::find();
        $file = null === $testCase ? false : (new ReflectionClass($testCase::class))->getFileName();

        if (false !== $file) {
            return self::findPackageRoot($file);
        }

        // Defensive: apply() only reaches the 'self' branch while ttt's own
        // PHPUnit extension is applying attributes for a running test, which
        // always has a TestCase instance somewhere in the call stack.
        // @codeCoverageIgnoreStart
        throw new RuntimeException('Unable to resolve projectPath "self": no PHPUnit\Framework\TestCase found in the call stack.', 1752561612);
        // @codeCoverageIgnoreEnd
    }

    private static function findPackageRoot(string $file): string
    {
        $directory = dirname($file);

        while (!is_file($directory.'/composer.json')) {
            $parent = dirname($directory);

            // Defensive: every test file that ttt processes lives inside a
            // Composer package, so the filesystem root is never reached in practice.
            // @codeCoverageIgnoreStart
            if ($parent === $directory) {
                throw new RuntimeException(sprintf('Unable to resolve projectPath "self": no composer.json found above "%s".', $file), 1752561613);
            }
            // @codeCoverageIgnoreEnd

            $directory = $parent;
        }

        return $directory;
    }
}
