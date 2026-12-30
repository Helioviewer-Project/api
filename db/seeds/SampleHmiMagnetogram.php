<?php
declare(strict_types=1);

require_once __DIR__ . '/../SampleSeed.php';

/**
 * 7 sample images of HMI magnetogram (2024-12-31) from db/sample/HMI_magnetogram.tar.
 * Generated from the rows the old installer wrote for these files; do not edit by hand.
 */
final class SampleHmiMagnetogram extends SampleSeed
{
    protected string $tar = 'HMI_magnetogram';

    protected array $columns = ['filepath', 'filename', 'date', 'date_end', 'sourceId', 'scale', 'width', 'height', 'refPixelX', 'refPixelY', 'layeringOrder', 'DSUN_OBS', 'SOLAR_R', 'RADIUS', 'CDELT1', 'CDELT2', 'CRVAL1', 'CRVAL2', 'CRPIX1', 'CRPIX2', 'XCEN', 'YCEN', 'CROTA1', 'process', 'groupOne', 'groupTwo', 'groupThree'];

    protected array $rows = [
        ['/HMI/2024/12/31/magnetogram', '2024_12_31__00_00_22_100__SDO_HMI_HMI_magnetogram.jp2', '2024-12-31 00:00:22', null, 19, 0.589954, 4096, 4096, 2048.5, 2048.5, 1, 147093000000, 0, 0, 0.6, 0.6, 0, 0, 2048.5, 2048.5, 0, 0, 0, 1, 0, 0, 0],
        ['/HMI/2024/12/31/magnetogram', '2024_12_31__00_01_07_100__SDO_HMI_HMI_magnetogram.jp2', '2024-12-31 00:01:07', null, 19, 0.589955, 4096, 4096, 2048.5, 2048.5, 1, 147093000000, 0, 0, 0.6, 0.6, 0, 0, 2048.5, 2048.5, 0, 0, 0, 1, 0, 0, 0],
        ['/HMI/2024/12/31/magnetogram', '2024_12_31__00_01_52_100__SDO_HMI_HMI_magnetogram.jp2', '2024-12-31 00:01:52', null, 19, 0.589955, 4096, 4096, 2048.5, 2048.5, 1, 147093000000, 0, 0, 0.6, 0.6, 0, 0, 2048.5, 2048.5, 0, 0, 0, 1, 0, 0, 0],
        ['/HMI/2024/12/31/magnetogram', '2024_12_31__00_02_37_100__SDO_HMI_HMI_magnetogram.jp2', '2024-12-31 00:02:37', null, 19, 0.589956, 4096, 4096, 2048.5, 2048.5, 1, 147094000000, 0, 0, 0.6, 0.6, 0, 0, 2048.5, 2048.5, 0, 0, 0, 1, 0, 0, 0],
        ['/HMI/2024/12/31/magnetogram', '2024_12_31__00_03_22_100__SDO_HMI_HMI_magnetogram.jp2', '2024-12-31 00:03:22', null, 19, 0.589956, 4096, 4096, 2048.5, 2048.5, 1, 147094000000, 0, 0, 0.6, 0.6, 0, 0, 2048.5, 2048.5, 0, 0, 0, 1, 0, 0, 0],
        ['/HMI/2024/12/31/magnetogram', '2024_12_31__00_04_07_100__SDO_HMI_HMI_magnetogram.jp2', '2024-12-31 00:04:07', null, 19, 0.589957, 4096, 4096, 2048.5, 2048.5, 1, 147094000000, 0, 0, 0.6, 0.6, 0, 0, 2048.5, 2048.5, 0, 0, 0, 1, 0, 0, 0],
        ['/HMI/2024/12/31/magnetogram', '2024_12_31__00_04_52_100__SDO_HMI_HMI_magnetogram.jp2', '2024-12-31 00:04:52', null, 19, 0.589957, 4096, 4096, 2048.5, 2048.5, 1, 147094000000, 0, 0, 0.6, 0.6, 0, 0, 2048.5, 2048.5, 0, 0, 0, 1, 0, 0, 0],
    ];
}
