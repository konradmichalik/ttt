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

namespace KonradMichalik\Ttt\Tests\Handler;

use KonradMichalik\Ttt\Attribute\WithEnvironment;
use KonradMichalik\Ttt\Handler\EnvironmentSnapshot;
use PHPUnit\Framework\Attributes\{CoversClass, PreserveGlobalState, RunInSeparateProcess, Test};
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Core\Environment;

/**
 * EnvironmentSnapshotTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
#[CoversClass(EnvironmentSnapshot::class)]
final class EnvironmentSnapshotTest extends TestCase
{
    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function capturesNothingWhenTheEnvironmentWasNeverInitialized(): void
    {
        self::assertNull(EnvironmentSnapshot::capture());
    }

    #[Test]
    #[WithEnvironment(context: 'Development')]
    public function initializesTheCapturedValuesAgain(): void
    {
        $snapshot = EnvironmentSnapshot::capture();
        self::assertNotNull($snapshot);
        $projectPath = Environment::getProjectPath();

        $snapshot->initialize('Production');
        self::assertSame('Production', (string) Environment::getContext());
        self::assertSame($projectPath, Environment::getProjectPath());

        $snapshot->initialize();
        self::assertSame('Development', (string) Environment::getContext());
    }
}
