<?php
declare(strict_types=1);

require_once __DIR__ . '/../SampleSeed.php';

/**
 * 5 sample images of LASCO-C3 white-light (2023-12-01) from db/sample/LASCO-C3_white-light.tar.
 * Generated from the rows the old installer wrote for these files; do not edit by hand.
 */
final class SampleLascoC3WhiteLight extends SampleSeed
{
    protected string $tar = 'LASCO-C3_white-light';

    protected array $columns = ['filepath', 'filename', 'date', 'date_end', 'sourceId', 'scale', 'width', 'height', 'refPixelX', 'refPixelY', 'layeringOrder', 'DSUN_OBS', 'SOLAR_R', 'RADIUS', 'CDELT1', 'CDELT2', 'CRVAL1', 'CRVAL2', 'CRPIX1', 'CRPIX2', 'XCEN', 'YCEN', 'CROTA1', 'process', 'groupOne', 'groupTwo', 'groupThree'];

    protected array $rows = [
        ['/LASCO-C3/2023/12/01/white-light', '2023_12_01__00_06_07_373__SOHO_LASCO_C3_white-light.jp2', '2023-12-01 00:06:07', null, 5, 56, 1024, 1024, 519.2, 533.5, 3, 0, 0, 0, 56, 56, 0, 0, 519.2, 533.5, 0, 0, -7.42291, 1, 0, 0, 0],
        ['/LASCO-C3/2023/12/01/white-light', '2023_12_01__00_18_07_563__SOHO_LASCO_C3_white-light.jp2', '2023-12-01 00:18:08', null, 5, 56, 1024, 1024, 519.2, 533.5, 3, 0, 0, 0, 56, 56, 0, 0, 519.2, 533.5, 0, 0, -7.42291, 1, 0, 0, 0],
        ['/LASCO-C3/2023/12/01/white-light', '2023_12_01__00_30_07_456__SOHO_LASCO_C3_white-light.jp2', '2023-12-01 00:30:07', null, 5, 56, 1024, 1024, 519.2, 533.5, 3, 0, 0, 0, 56, 56, 0, 0, 519.2, 533.5, 0, 0, -7.42291, 1, 0, 0, 0],
        ['/LASCO-C3/2023/12/01/white-light', '2023_12_01__00_42_07_847__SOHO_LASCO_C3_white-light.jp2', '2023-12-01 00:42:08', null, 5, 56, 1024, 1024, 519.2, 533.5, 3, 0, 0, 0, 56, 56, 0, 0, 519.2, 533.5, 0, 0, -7.42291, 1, 0, 0, 0],
        ['/LASCO-C3/2023/12/01/white-light', '2023_12_01__00_54_07_438__SOHO_LASCO_C3_white-light.jp2', '2023-12-01 00:54:07', null, 5, 56, 1024, 1024, 519.2, 533.5, 3, 0, 0, 0, 56, 56, 0, 0, 519.2, 533.5, 0, 0, -7.42291, 1, 0, 0, 0],
    ];
}
