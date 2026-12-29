<?php
declare(strict_types=1);

require_once __DIR__ . '/../SampleSeed.php';

/**
 * 9 sample images of RHESSI VIS FWDFIT (2018-02-11) from db/sample/RHESSI_VIS_FWDFIT.tar.
 * Generated from the rows the old installer wrote for these files; do not edit by hand.
 */
final class SampleRhessiVisFwdfit extends SampleSeed
{
    protected string $tar = 'RHESSI_VIS_FWDFIT';

    protected array $columns = ['filepath', 'filename', 'date', 'date_end', 'sourceId', 'scale', 'width', 'height', 'refPixelX', 'refPixelY', 'layeringOrder', 'DSUN_OBS', 'SOLAR_R', 'RADIUS', 'CDELT1', 'CDELT2', 'CRVAL1', 'CRVAL2', 'CRPIX1', 'CRPIX2', 'XCEN', 'YCEN', 'CROTA1', 'process', 'groupOne', 'groupTwo', 'groupThree'];

    protected array $rows = [
        ['/RHESSI/2018/02/11/VIS_FWDFIT', '2018_02_11__01_07_12_200__RHESSI_RHESSI_VIS_FWDFIT_12-25keV.jp2', '2018-02-11 01:07:12', null, 127, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
        ['/RHESSI/2018/02/11/VIS_FWDFIT', '2018_02_11__01_07_44_800__RHESSI_RHESSI_VIS_FWDFIT_3-6keV.jp2', '2018-02-11 01:07:45', null, 125, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
        ['/RHESSI/2018/02/11/VIS_FWDFIT', '2018_02_11__01_08_02_800__RHESSI_RHESSI_VIS_FWDFIT_12-25keV.jp2', '2018-02-11 01:08:03', null, 127, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
        ['/RHESSI/2018/02/11/VIS_FWDFIT', '2018_02_11__01_08_21_800__RHESSI_RHESSI_VIS_FWDFIT_12-25keV.jp2', '2018-02-11 01:08:22', null, 127, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
        ['/RHESSI/2018/02/11/VIS_FWDFIT', '2018_02_11__01_08_21_800__RHESSI_RHESSI_VIS_FWDFIT_25-50keV.jp2', '2018-02-11 01:08:22', null, 128, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
        ['/RHESSI/2018/02/11/VIS_FWDFIT', '2018_02_11__01_08_40_800__RHESSI_RHESSI_VIS_FWDFIT_25-50keV.jp2', '2018-02-11 01:08:41', null, 128, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
        ['/RHESSI/2018/02/11/VIS_FWDFIT', '2018_02_11__01_09_00_800__RHESSI_RHESSI_VIS_FWDFIT_12-25keV.jp2', '2018-02-11 01:09:01', null, 127, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
        ['/RHESSI/2018/02/11/VIS_FWDFIT', '2018_02_11__01_09_22_800__RHESSI_RHESSI_VIS_FWDFIT_12-25keV.jp2', '2018-02-11 01:09:23', null, 127, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
        ['/RHESSI/2018/02/11/VIS_FWDFIT', '2018_02_11__01_09_22_800__RHESSI_RHESSI_VIS_FWDFIT_6-12keV.jp2', '2018-02-11 01:09:23', null, 126, 1.48037, 101, 101, 44.1574, 109.69, 1, 0, 0, 0, 1.5, 1.5, 0, 0, 44.1574, 109.69, 10.2638, -88.0344, 0, 1, 0, 0, 0],
    ];
}
