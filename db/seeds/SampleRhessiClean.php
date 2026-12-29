<?php
declare(strict_types=1);

require_once __DIR__ . '/../SampleSeed.php';

/**
 * 6 sample images of RHESSI Clean (2018-02-11) from db/sample/RHESSI_Clean.tar.
 * Generated from the rows the old installer wrote for these files; do not edit by hand.
 */
final class SampleRhessiClean extends SampleSeed
{
    protected string $tar = 'RHESSI_Clean';

    protected array $columns = ['filepath', 'filename', 'date', 'date_end', 'sourceId', 'scale', 'width', 'height', 'refPixelX', 'refPixelY', 'layeringOrder', 'DSUN_OBS', 'SOLAR_R', 'RADIUS', 'CDELT1', 'CDELT2', 'CRVAL1', 'CRVAL2', 'CRPIX1', 'CRPIX2', 'XCEN', 'YCEN', 'CROTA1', 'process', 'groupOne', 'groupTwo', 'groupThree'];

    protected array $rows = [
        ['/RHESSI/2018/02/11/Clean', '2018_02_11__01_07_44_800__RHESSI_RHESSI_Clean_3-6keV.jp2', '2018-02-11 01:07:45', null, 101, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
        ['/RHESSI/2018/02/11/Clean', '2018_02_11__01_08_02_800__RHESSI_RHESSI_Clean_12-25keV.jp2', '2018-02-11 01:08:03', null, 103, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
        ['/RHESSI/2018/02/11/Clean', '2018_02_11__01_08_21_800__RHESSI_RHESSI_Clean_12-25keV.jp2', '2018-02-11 01:08:22', null, 103, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
        ['/RHESSI/2018/02/11/Clean', '2018_02_11__01_09_00_800__RHESSI_RHESSI_Clean_12-25keV.jp2', '2018-02-11 01:09:01', null, 103, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
        ['/RHESSI/2018/02/11/Clean', '2018_02_11__01_09_22_800__RHESSI_RHESSI_Clean_12-25keV.jp2', '2018-02-11 01:09:23', null, 103, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
        ['/RHESSI/2018/02/11/Clean', '2018_02_11__01_09_22_800__RHESSI_RHESSI_Clean_6-12keV.jp2', '2018-02-11 01:09:23', null, 102, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
    ];
}
