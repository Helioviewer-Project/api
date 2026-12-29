<?php
declare(strict_types=1);

require_once __DIR__ . '/../SampleSeed.php';

/**
 * 1 sample images of NSO-GONG 6562 (2024-12-31) from db/sample/NSO-GONG_6562.tar.
 * Generated from the rows the old installer wrote for these files; do not edit by hand.
 */
final class SampleNsoGong6562 extends SampleSeed
{
    protected string $tar = 'NSO-GONG_6562';

    protected array $columns = ['filepath', 'filename', 'date', 'date_end', 'sourceId', 'scale', 'width', 'height', 'refPixelX', 'refPixelY', 'layeringOrder', 'DSUN_OBS', 'SOLAR_R', 'RADIUS', 'CDELT1', 'CDELT2', 'CRVAL1', 'CRVAL2', 'CRPIX1', 'CRPIX2', 'XCEN', 'YCEN', 'CROTA1', 'process', 'groupOne', 'groupTwo', 'groupThree'];

    protected array $rows = [
        ['/NSO-GONG/2024/12/31/6562', '2024_12_31__00_00_42__NSO-GONG_GONG_H-alpha_6562.jp2', '2024-12-31 00:00:42', null, 94, 1.06631, 2048, 2048, 1024.5, 1024.5, 1, 147110000000, 975.907, 900, 1.08434, 1.08434, 0, 0, 1024.5, 1024.5, 0, 0, 0, 1, 0, 0, 0],
    ];
}
