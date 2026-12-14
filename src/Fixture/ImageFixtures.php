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

use function imagecolorallocate;
use function imagecreatetruecolor;
use function imagefill;
use function imagepng;
use function sprintf;

/**
 * ImageFixtures.
 *
 * Creates disposable PNG test images via GD - shared replacement for
 * per-repository "create test image" traits. Requires ext-gd.
 *
 * Without an explicit path the file is named image.png and lives in its own
 * TempDirectory, which TttExtension removes after the test (without the
 * extension, call TempDirectory::removeAll()). The lifetime rules of
 * TempDirectory apply. A file at an explicit path is left to the caller.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
final class ImageFixtures
{
    // Static-only utility: the constructor exists solely to forbid instantiation.
    // @codeCoverageIgnoreStart
    private function __construct() {}
    // @codeCoverageIgnoreEnd

    /**
     * @param array{int, int, int} $rgb
     *
     * @return string Absolute path of the created PNG file
     */
    public static function createPng(int $width = 64, int $height = 64, array $rgb = [200, 200, 200], ?string $path = null): string
    {
        if ($width < 1 || $height < 1) {
            throw new InvalidArgumentException(sprintf('Image dimensions must be positive, got %dx%d.', $width, $height), 1752561610);
        }

        [$red, $green, $blue] = $rgb;

        if ($red < 0 || $red > 255 || $green < 0 || $green > 255 || $blue < 0 || $blue > 255) {
            throw new InvalidArgumentException(sprintf('RGB components must be within 0-255, got [%d, %d, %d].', $red, $green, $blue), 1752561611);
        }

        $path ??= TempDirectory::create('ttt-image')->path().'/image.png';

        $image = imagecreatetruecolor($width, $height);

        if (false === $image) {
            // Defensive: imagecreatetruecolor() cannot fail for the validated dimensions above.
            // @codeCoverageIgnoreStart
            throw new RuntimeException('Unable to create GD image resource.', 1752561602);
            // @codeCoverageIgnoreEnd
        }

        $color = imagecolorallocate($image, $red, $green, $blue);
        imagefill($image, 0, 0, (int) $color);
        imagepng($image, $path);

        return $path;
    }
}
