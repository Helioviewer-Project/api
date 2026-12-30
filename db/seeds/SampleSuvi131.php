<?php
declare(strict_types=1);

require_once __DIR__ . '/../SampleSeed.php';

/**
 * 1 sample images of SUVI 131 (2024-12-31) from db/sample/SUVI_131.tar.
 * Generated from the rows the old installer wrote for these files; do not edit by hand.
 */
final class SampleSuvi131 extends SampleSeed
{
    protected string $tar = 'SUVI_131';

    protected array $columns = ['filepath', 'filename', 'date', 'date_end', 'sourceId', 'scale', 'width', 'height', 'refPixelX', 'refPixelY', 'layeringOrder', 'DSUN_OBS', 'SOLAR_R', 'RADIUS', 'CDELT1', 'CDELT2', 'CRVAL1', 'CRVAL2', 'CRPIX1', 'CRPIX2', 'XCEN', 'YCEN', 'CROTA1', 'process', 'groupOne', 'groupTwo', 'groupThree'];

    protected array $rows = [
        ['/SUVI/2024/12/31/131', '2024_12_31__00_02_11__GOES-R_SUVI_SUVI_131.jp2', '2024-12-31 00:02:11', null, 2001, 2.45859, 1280, 1280, 640.5, 640.5, 1, 147120000000, 0, 0, 2.5, 2.5, 0, 0, 640.5, 640.5, 0, 0, 0, 1, 0, 0, 0],
    ];
}
