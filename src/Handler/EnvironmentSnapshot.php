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

use Error;
use TYPO3\CMS\Core\Core\{ApplicationContext, Environment};

/**
 * EnvironmentSnapshot.
 *
 * The values TYPO3's Environment was initialized with. Shared by the handlers
 * that put the Environment back after a test (WithEnvironment) or change only
 * its application context (InApplicationContext).
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
final readonly class EnvironmentSnapshot
{
    private function __construct(
        private string $context,
        private bool $cli,
        private bool $composerMode,
        private string $projectPath,
        private string $publicPath,
        private string $varPath,
        private string $configPath,
        private string $currentScript,
        private string $os,
    ) {}

    /**
     * @return self|null Null when the Environment was never initialized in this process
     */
    public static function capture(): ?self
    {
        try {
            return new self(
                (string) Environment::getContext(),
                Environment::isCli(),
                Environment::isComposerMode(),
                Environment::getProjectPath(),
                Environment::getPublicPath(),
                Environment::getVarPath(),
                Environment::getConfigPath(),
                Environment::getCurrentScript(),
                Environment::isWindows() ? 'WINDOWS' : 'UNIX',
            );
        } catch (Error) {
            return null;
        }
    }

    /**
     * Initializes the Environment with the captured values, optionally with
     * another application context.
     */
    public function initialize(?string $context = null): void
    {
        Environment::initialize(
            new ApplicationContext($context ?? $this->context),
            $this->cli,
            $this->composerMode,
            $this->projectPath,
            $this->publicPath,
            $this->varPath,
            $this->configPath,
            $this->currentScript,
            $this->os,
        );
    }
}
