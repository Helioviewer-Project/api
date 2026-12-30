<?php
declare(strict_types=1);

require_once __DIR__ . '/../SampleSeed.php';

/**
 * 1 sample images of AIA 4500 (2024-12-31) from db/sample/AIA_4500.tar.
 * Generated from the rows the old installer wrote for these files; do not edit by hand.
 */
final class SampleAia4500 extends SampleSeed
{
    protected string $tar = 'AIA_4500';

    protected array $columns = ['filepath', 'filename', 'date', 'date_end', 'sourceId', 'scale', 'width', 'height', 'refPixelX', 'refPixelY', 'layeringOrder', 'DSUN_OBS', 'SOLAR_R', 'RADIUS', 'CDELT1', 'CDELT2', 'CRVAL1', 'CRVAL2', 'CRPIX1', 'CRPIX2', 'XCEN', 'YCEN', 'CROTA1', 'process', 'groupOne', 'groupTwo', 'groupThree'];

    protected array $rows = [
        ['/AIA/2024/12/31/4500', '2024_12_31__00_00_05_962__SDO_AIA_AIA_4500.jp2', '2024-12-31 00:00:06', null, 17, 0.589954, 4096, 4096, 2048.5, 2048.5, 1, 147093000000, 0, 0, 0.6, 0.6, 0, 0, 2048.5, 2048.5, 0, 0, 0, 1, 0, 0, 0],
    ];
}
