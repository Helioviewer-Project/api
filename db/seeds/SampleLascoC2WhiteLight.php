<?php
declare(strict_types=1);

require_once __DIR__ . '/../SampleSeed.php';

/**
 * 5 sample images of LASCO-C2 white-light (2023-12-01) from db/sample/LASCO-C2_white-light.tar.
 * Generated from the rows the old installer wrote for these files; do not edit by hand.
 */
final class SampleLascoC2WhiteLight extends SampleSeed
{
    protected string $tar = 'LASCO-C2_white-light';

    protected array $columns = ['filepath', 'filename', 'date', 'date_end', 'sourceId', 'scale', 'width', 'height', 'refPixelX', 'refPixelY', 'layeringOrder', 'DSUN_OBS', 'SOLAR_R', 'RADIUS', 'CDELT1', 'CDELT2', 'CRVAL1', 'CRVAL2', 'CRPIX1', 'CRPIX2', 'XCEN', 'YCEN', 'CROTA1', 'process', 'groupOne', 'groupTwo', 'groupThree'];

    protected array $rows = [
        ['/LASCO-C2/2023/12/01/white-light', '2023_12_01__00_00_07_476__SOHO_LASCO_C2_white-light.jp2', '2023-12-01 00:00:07', null, 4, 11.9, 1024, 1024, 511.2, 507.5, 2, 0, 0, 0, 11.9, 11.9, 0, 0, 511.2, 507.5, 0, 0, -6.69234, 1, 0, 0, 0],
        ['/LASCO-C2/2023/12/01/white-light', '2023_12_01__00_12_07_568__SOHO_LASCO_C2_white-light.jp2', '2023-12-01 00:12:08', null, 4, 11.9, 1024, 1024, 511.2, 507.5, 2, 0, 0, 0, 11.9, 11.9, 0, 0, 511.2, 507.5, 0, 0, -6.69291, 1, 0, 0, 0],
        ['/LASCO-C2/2023/12/01/white-light', '2023_12_01__00_24_08_859__SOHO_LASCO_C2_white-light.jp2', '2023-12-01 00:24:09', null, 4, 11.9, 1024, 1024, 511.2, 507.5, 2, 0, 0, 0, 11.9, 11.9, 0, 0, 511.2, 507.5, 0, 0, -6.69291, 1, 0, 0, 0],
        ['/LASCO-C2/2023/12/01/white-light', '2023_12_01__00_36_07_450__SOHO_LASCO_C2_white-light.jp2', '2023-12-01 00:36:07', null, 4, 11.9, 1024, 1024, 511.2, 507.5, 2, 0, 0, 0, 11.9, 11.9, 0, 0, 511.2, 507.5, 0, 0, -6.69291, 1, 0, 0, 0],
        ['/LASCO-C2/2023/12/01/white-light', '2023_12_01__00_48_07_442__SOHO_LASCO_C2_white-light.jp2', '2023-12-01 00:48:07', null, 4, 11.9, 1024, 1024, 511.2, 507.5, 2, 0, 0, 0, 11.9, 11.9, 0, 0, 511.2, 507.5, 0, 0, -6.69291, 1, 0, 0, 0],
    ];
}
