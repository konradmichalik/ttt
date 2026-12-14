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

use KonradMichalik\Ttt\Attribute\{Typo3ConfVarsSentinel, WithExtensionConfiguration, WithTypo3ConfVars};
use KonradMichalik\Ttt\Handler\ExtensionConfigurationHandler;
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

/**
 * ExtensionConfigurationHandlerTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
#[CoversClass(ExtensionConfigurationHandler::class)]
#[CoversClass(WithExtensionConfiguration::class)]
final class ExtensionConfigurationHandlerTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_CONF_VARS']);
    }

    #[Test]
    public function supportsOnlyItsOwnAttribute(): void
    {
        $handler = new ExtensionConfigurationHandler();

        self::assertTrue($handler->supports(new WithExtensionConfiguration('my_ext', [])));
        self::assertFalse($handler->supports(new WithTypo3ConfVars([])));
    }

    #[Test]
    public function makesTheValuesReadableThroughExtensionConfiguration(): void
    {
        $restore = (new ExtensionConfigurationHandler())->apply(
            new WithExtensionConfiguration('my_ext', ['trailingSlash' => '1', 'mode' => 'strict']),
        );

        $configuration = new ExtensionConfiguration();
        self::assertSame('1', $configuration->get('my_ext', 'trailingSlash'));
        self::assertSame('strict', $configuration->get('my_ext', 'mode'));
        self::assertSame(['trailingSlash' => '1', 'mode' => 'strict'], $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['my_ext']);

        $restore();
    }

    #[Test]
    public function keepsConfigurationOfOtherExtensionsAndRestoresAll(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS'] = ['other' => ['a' => 'b']];

        $restore = (new ExtensionConfigurationHandler())->apply(new WithExtensionConfiguration('my_ext', ['x' => 'y']));

        self::assertSame(['other' => ['a' => 'b'], 'my_ext' => ['x' => 'y']], $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']);

        $restore();

        self::assertSame(['other' => ['a' => 'b']], $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']);
    }

    #[Test]
    public function removesTheGlobalAgainWhenItWasUnset(): void
    {
        $restore = (new ExtensionConfigurationHandler())->apply(new WithExtensionConfiguration('my_ext', ['x' => 'y']));
        $restore();

        self::assertArrayNotHasKey('TYPO3_CONF_VARS', $GLOBALS);
    }

    #[Test]
    public function sentinelClearsAKeyThatIsAlreadyConfigured(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['my_ext'] = ['keep' => 'a', 'drop' => 'b'];

        $restore = (new ExtensionConfigurationHandler())->apply(
            new WithExtensionConfiguration('my_ext', ['drop' => Typo3ConfVarsSentinel::Unset]),
        );

        self::assertSame(['keep' => 'a'], $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['my_ext']);

        $restore();

        self::assertSame(['keep' => 'a', 'drop' => 'b'], $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['my_ext']);
    }
}
