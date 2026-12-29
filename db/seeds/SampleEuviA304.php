<?php
declare(strict_types=1);

require_once __DIR__ . '/../SampleSeed.php';

/**
 * 6 sample images of EUVI-A 304 (2024-10-08) from db/sample/EUVI-A_304.tar.
 * Generated from the rows the old installer wrote for these files; do not edit by hand.
 */
final class SampleEuviA304 extends SampleSeed
{
    protected string $tar = 'EUVI-A_304';

    protected array $columns = ['filepath', 'filename', 'date', 'date_end', 'sourceId', 'scale', 'width', 'height', 'refPixelX', 'refPixelY', 'layeringOrder', 'DSUN_OBS', 'SOLAR_R', 'RADIUS', 'CDELT1', 'CDELT2', 'CRVAL1', 'CRVAL2', 'CRPIX1', 'CRPIX2', 'XCEN', 'YCEN', 'CROTA1', 'process', 'groupOne', 'groupTwo', 'groupThree'];

    protected array $rows = [
        ['/EUVI-A/2024/10/08/304', '2024_10_08__01_05_45_008__STEREO-A_SECCHI_EUVI_304.jp2', '2024-10-08 01:05:45', null, 23, 1.5294, 2048, 2048, 1024.72, 921.536, 2, 144098000000, 0, 0, 1.58777, 1.58777, 0, 0, 1024.72, 921.536, -0.351397, 163.484, 0, 1, 0, 0, 0],
        ['/EUVI-A/2024/10/08/304', '2024_10_08__01_15_15_021__STEREO-A_SECCHI_EUVI_304.jp2', '2024-10-08 01:15:15', null, 23, 1.5294, 2048, 2048, 1024.72, 921.536, 2, 144098000000, 0, 0, 1.58777, 1.58777, 0, 0, 1024.72, 921.536, -0.351397, 163.484, 0, 1, 0, 0, 0],
        ['/EUVI-A/2024/10/08/304', '2024_10_08__01_25_45_006__STEREO-A_SECCHI_EUVI_304.jp2', '2024-10-08 01:25:45', null, 23, 1.5294, 2048, 2048, 1024.72, 921.535, 2, 144098000000, 0, 0, 1.58777, 1.58777, 0, 0, 1024.72, 921.535, -0.351397, 163.485, 0, 1, 0, 0, 0],
        ['/EUVI-A/2024/10/08/304', '2024_10_08__01_35_45_011__STEREO-A_SECCHI_EUVI_304.jp2', '2024-10-08 01:35:45', null, 23, 1.5294, 2048, 2048, 1024.72, 921.535, 2, 144098000000, 0, 0, 1.58777, 1.58777, 0, 0, 1024.72, 921.535, -0.351397, 163.485, 0, 1, 0, 0, 0],
        ['/EUVI-A/2024/10/08/304', '2024_10_08__01_45_15_023__STEREO-A_SECCHI_EUVI_304.jp2', '2024-10-08 01:45:15', null, 23, 1.5294, 2048, 2048, 1024.72, 921.535, 2, 144098000000, 0, 0, 1.58777, 1.58777, 0, 0, 1024.72, 921.535, -0.351397, 163.485, 0, 1, 0, 0, 0],
        ['/EUVI-A/2024/10/08/304', '2024_10_08__01_55_45_009__STEREO-A_SECCHI_EUVI_304.jp2', '2024-10-08 01:55:45', null, 23, 1.5294, 2048, 2048, 1024.72, 921.535, 2, 144098000000, 0, 0, 1.58777, 1.58777, 0, 0, 1024.72, 921.535, -0.351397, 163.485, 0, 1, 0, 0, 0],
    ];
}
