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

use KonradMichalik\Ttt\Handler\GlobalState;
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;

/**
 * GlobalStateTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
#[CoversClass(GlobalState::class)]
final class GlobalStateTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($GLOBALS['TTT_GLOBAL_STATE']);
    }

    #[Test]
    public function restoresAnExistingTopLevelValue(): void
    {
        $GLOBALS['TTT_GLOBAL_STATE'] = 'before';
        $restore = GlobalState::snapshot('TTT_GLOBAL_STATE');

        $GLOBALS['TTT_GLOBAL_STATE'] = 'during';
        $restore();

        self::assertSame('before', $GLOBALS['TTT_GLOBAL_STATE']);
    }

    #[Test]
    public function restoresAnExistingNullAsNullInsteadOfRemovingTheKey(): void
    {
        $GLOBALS['TTT_GLOBAL_STATE'] = null;
        $restore = GlobalState::snapshot('TTT_GLOBAL_STATE');

        $GLOBALS['TTT_GLOBAL_STATE'] = 'during';
        $restore();

        self::assertArrayHasKey('TTT_GLOBAL_STATE', $GLOBALS);
        self::assertNull($GLOBALS['TTT_GLOBAL_STATE']);
    }

    #[Test]
    public function removesATopLevelValueThatDidNotExist(): void
    {
        $restore = GlobalState::snapshot('TTT_GLOBAL_STATE');

        $GLOBALS['TTT_GLOBAL_STATE'] = 'during';
        $restore();

        self::assertArrayNotHasKey('TTT_GLOBAL_STATE', $GLOBALS);
    }

    #[Test]
    public function restoresANestedValueAndKeepsItsSiblings(): void
    {
        $GLOBALS['TTT_GLOBAL_STATE'] = ['a' => ['b' => 'before'], 'sibling' => 1];
        $restore = GlobalState::snapshot('TTT_GLOBAL_STATE', 'a', 'b');

        $GLOBALS['TTT_GLOBAL_STATE']['a']['b'] = 'during';
        $GLOBALS['TTT_GLOBAL_STATE']['sibling'] = 2;
        $restore();

        self::assertSame(['a' => ['b' => 'before'], 'sibling' => 2], $GLOBALS['TTT_GLOBAL_STATE']);
    }

    #[Test]
    public function removesANestedValueThatDidNotExistAndKeepsItsParent(): void
    {
        $GLOBALS['TTT_GLOBAL_STATE'] = ['a' => ['keep' => true]];
        $restore = GlobalState::snapshot('TTT_GLOBAL_STATE', 'a', 'b');

        $GLOBALS['TTT_GLOBAL_STATE']['a']['b'] = 'during';
        $restore();

        self::assertSame(['a' => ['keep' => true]], $GLOBALS['TTT_GLOBAL_STATE']);
    }

    #[Test]
    public function doesNotCreateTheParentWhenTheValueDidNotExistAndTheParentIsGone(): void
    {
        $restore = GlobalState::snapshot('TTT_GLOBAL_STATE', 'a', 'b');

        $restore();

        self::assertArrayNotHasKey('TTT_GLOBAL_STATE', $GLOBALS);
    }

    #[Test]
    public function recreatesTheParentWhenTheValueExistedBefore(): void
    {
        $GLOBALS['TTT_GLOBAL_STATE'] = ['a' => ['b' => 'before']];
        $restore = GlobalState::snapshot('TTT_GLOBAL_STATE', 'a', 'b');

        unset($GLOBALS['TTT_GLOBAL_STATE']);
        $restore();

        self::assertSame(['a' => ['b' => 'before']], $GLOBALS['TTT_GLOBAL_STATE']);
    }
}
