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

namespace KonradMichalik\Ttt\Attribute;

use Attribute;

/**
 * WithExtensionConfiguration.
 *
 * Deep-merges the given settings into
 * $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS'][$extension], which is where
 * ExtensionConfiguration::get() reads from. Shorthand for the matching
 * #[WithTypo3ConfVars], with the same restore guarantee.
 *
 * <code>
 * #[WithExtensionConfiguration('my_ext', ['trailingSlash' => '1'])]
 * public function matchesWithTrailingSlash(): void {}
 * </code>
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class WithExtensionConfiguration implements TttAttribute
{
    /**
     * @param non-empty-string     $extension
     * @param array<string, mixed> $configuration
     */
    public function __construct(
        public string $extension,
        public array $configuration,
    ) {}
}
