<?php
declare(strict_types=1);

require_once __DIR__ . '/../SampleSeed.php';

/**
 * 5 sample images of KCor 735 (2024-04-09) from db/sample/KCor_735.tar.
 * Generated from the rows the old installer wrote for these files; do not edit by hand.
 */
final class SampleKcor735 extends SampleSeed
{
    protected string $tar = 'KCor_735';

    protected array $columns = ['filepath', 'filename', 'date', 'date_end', 'sourceId', 'scale', 'width', 'height', 'refPixelX', 'refPixelY', 'layeringOrder', 'DSUN_OBS', 'SOLAR_R', 'RADIUS', 'CDELT1', 'CDELT2', 'CRVAL1', 'CRVAL2', 'CRPIX1', 'CRPIX2', 'XCEN', 'YCEN', 'CROTA1', 'process', 'groupOne', 'groupTwo', 'groupThree'];

    protected array $rows = [
        ['/KCor/2024/04/09/735', '2024_04_09__17_48_52__MLSO_KCOR_KCOR_white-light-pB.jp2', '2024-04-09 17:48:52', null, 83, 5.65295, 1024, 1024, 512.5, 512.5, 1, 149862000000, 0, 0, 5.643, 5.643, 0, 0, 512.5, 512.5, 0, 0, 0, 1, 0, 0, 0],
        ['/KCor/2024/04/09/735', '2024_04_09__17_49_07__MLSO_KCOR_KCOR_white-light-pB.jp2', '2024-04-09 17:49:07', null, 83, 5.65295, 1024, 1024, 512.5, 512.5, 1, 149862000000, 0, 0, 5.643, 5.643, 0, 0, 512.5, 512.5, 0, 0, 0, 1, 0, 0, 0],
        ['/KCor/2024/04/09/735', '2024_04_09__17_49_22__MLSO_KCOR_KCOR_white-light-pB.jp2', '2024-04-09 17:49:22', null, 83, 5.65295, 1024, 1024, 512.5, 512.5, 1, 149862000000, 0, 0, 5.643, 5.643, 0, 0, 512.5, 512.5, 0, 0, 0, 1, 0, 0, 0],
        ['/KCor/2024/04/09/735', '2024_04_09__17_49_37__MLSO_KCOR_KCOR_white-light-pB.jp2', '2024-04-09 17:49:37', null, 83, 5.65295, 1024, 1024, 512.5, 512.5, 1, 149862000000, 0, 0, 5.643, 5.643, 0, 0, 512.5, 512.5, 0, 0, 0, 1, 0, 0, 0],
        ['/KCor/2024/04/09/735', '2024_04_09__17_49_53__MLSO_KCOR_KCOR_white-light-pB.jp2', '2024-04-09 17:49:53', null, 83, 5.65295, 1024, 1024, 512.5, 512.5, 1, 149862000000, 0, 0, 5.643, 5.643, 0, 0, 512.5, 512.5, 0, 0, 0, 1, 0, 0, 0],
    ];
}
