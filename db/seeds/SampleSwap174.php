<?php
declare(strict_types=1);

require_once __DIR__ . '/../SampleSeed.php';

/**
 * 3 sample images of SWAP 174 (2024-12-31) from db/sample/SWAP_174.tar.
 * Generated from the rows the old installer wrote for these files; do not edit by hand.
 */
final class SampleSwap174 extends SampleSeed
{
    protected string $tar = 'SWAP_174';

    protected array $columns = ['filepath', 'filename', 'date', 'date_end', 'sourceId', 'scale', 'width', 'height', 'refPixelX', 'refPixelY', 'layeringOrder', 'DSUN_OBS', 'SOLAR_R', 'RADIUS', 'CDELT1', 'CDELT2', 'CRVAL1', 'CRVAL2', 'CRPIX1', 'CRPIX2', 'XCEN', 'YCEN', 'CROTA1', 'process', 'groupOne', 'groupTwo', 'groupThree'];

    protected array $rows = [
        ['/SWAP/2024/12/31/174', '2024_12_31__00_00_59__PROBA2_SWAP_SWAP_174.jp2', '2024-12-31 00:01:00', null, 32, 3.11202, 1024, 1024, 512.5, 512.5, 1, 147108000000, 0, 0, 3.16469, 3.16469, 0, 0, 512.5, 512.5, 0, 0, 0, 1, 0, 0, 0],
        ['/SWAP/2024/12/31/174', '2024_12_31__00_02_09__PROBA2_SWAP_SWAP_174.jp2', '2024-12-31 00:02:10', null, 32, 3.11202, 1024, 1024, 512.5, 512.5, 1, 147108000000, 0, 0, 3.16469, 3.16469, 0, 0, 512.5, 512.5, 0, 0, 0, 1, 0, 0, 0],
        ['/SWAP/2024/12/31/174', '2024_12_31__00_03_19__PROBA2_SWAP_SWAP_174.jp2', '2024-12-31 00:03:20', null, 32, 3.11203, 1024, 1024, 512.5, 512.5, 1, 147108000000, 0, 0, 3.16469, 3.16469, 0, 0, 512.5, 512.5, 0, 0, 0, 1, 0, 0, 0],
    ];
}
