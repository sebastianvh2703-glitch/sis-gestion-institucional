<?php

declare(strict_types=1);

foreach ([180, 192, 512] as $size) {
    $image = imagecreatetruecolor($size, $size);
    $background = imagecolorallocate($image, 15, 23, 42);
    $paper = imagecolorallocate($image, 248, 250, 252);
    $spine = imagecolorallocate($image, 79, 70, 229);
    $accent = imagecolorallocate($image, 245, 158, 11);
    imagefilledrectangle($image, 0, 0, $size - 1, $size - 1, $background);

    $leftPage = [
        (int) ($size * 0.20), (int) ($size * 0.29),
        (int) ($size * 0.48), (int) ($size * 0.36),
        (int) ($size * 0.48), (int) ($size * 0.75),
        (int) ($size * 0.20), (int) ($size * 0.68),
    ];
    $rightPage = [
        (int) ($size * 0.52), (int) ($size * 0.36),
        (int) ($size * 0.80), (int) ($size * 0.29),
        (int) ($size * 0.80), (int) ($size * 0.68),
        (int) ($size * 0.52), (int) ($size * 0.75),
    ];
    imagefilledpolygon($image, $leftPage, 4, $paper);
    imagefilledpolygon($image, $rightPage, 4, $paper);
    imagefilledrectangle($image, (int) ($size * 0.485), (int) ($size * 0.35), (int) ($size * 0.515), (int) ($size * 0.77), $spine);
    imagefilledellipse($image, (int) ($size * 0.77), (int) ($size * 0.22), (int) ($size * 0.105), (int) ($size * 0.105), $accent);

    imagepng($image, __DIR__.'/../public/icons/aulacore-'.$size.'.png');
    imagedestroy($image);
}
