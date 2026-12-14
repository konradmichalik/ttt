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
use KonradMichalik\Ttt\Attribute\{TttAttribute, WithExtensionConfiguration, WithTypo3ConfVars};

use function assert;

/**
 * ExtensionConfigurationHandler.
 *
 * Applies WithExtensionConfiguration by delegating to ConfVarsHandler with
 * the configuration placed under EXTENSIONS/<extension>, so merge and
 * restore behave exactly like #[WithTypo3ConfVars].
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
final class ExtensionConfigurationHandler implements AttributeHandler
{
    public function supports(TttAttribute $attribute): bool
    {
        return $attribute instanceof WithExtensionConfiguration;
    }

    public function apply(TttAttribute $attribute): Closure
    {
        assert($attribute instanceof WithExtensionConfiguration);

        return (new ConfVarsHandler())->apply(
            new WithTypo3ConfVars(['EXTENSIONS' => [$attribute->extension => $attribute->configuration]]),
        );
    }
}
