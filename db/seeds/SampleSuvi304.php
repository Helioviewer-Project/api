<?php
declare(strict_types=1);

require_once __DIR__ . '/../SampleSeed.php';

/**
 * 2 sample images of SUVI 304 (2024-12-31) from db/sample/SUVI_304.tar.
 * Generated from the rows the old installer wrote for these files; do not edit by hand.
 */
final class SampleSuvi304 extends SampleSeed
{
    protected string $tar = 'SUVI_304';

    protected array $columns = ['filepath', 'filename', 'date', 'date_end', 'sourceId', 'scale', 'width', 'height', 'refPixelX', 'refPixelY', 'layeringOrder', 'DSUN_OBS', 'SOLAR_R', 'RADIUS', 'CDELT1', 'CDELT2', 'CRVAL1', 'CRVAL2', 'CRPIX1', 'CRPIX2', 'XCEN', 'YCEN', 'CROTA1', 'process', 'groupOne', 'groupTwo', 'groupThree'];

    protected array $rows = [
        ['/SUVI/2024/12/31/304', '2024_12_31__00_00_21__GOES-R_SUVI_SUVI_304.jp2', '2024-12-31 00:00:21', null, 2005, 2.45858, 1280, 1280, 640.5, 640.5, 1, 147119000000, 0, 0, 2.5, 2.5, 0, 0, 640.5, 640.5, 0, 0, 0, 1, 0, 0, 0],
        ['/SUVI/2024/12/31/304', '2024_12_31__00_04_21__GOES-R_SUVI_SUVI_304.jp2', '2024-12-31 00:04:21', null, 2005, 2.45859, 1280, 1280, 640.5, 640.5, 1, 147120000000, 0, 0, 2.5, 2.5, 0, 0, 640.5, 640.5, 0, 0, 0, 1, 0, 0, 0],
    ];
}
