<?php
declare(strict_types=1);

require_once __DIR__ . '/../SampleSeed.php';

/**
 * 3 sample images of COR2-A white-light (2024-10-08) from db/sample/COR2-A_white-light.tar.
 * Generated from the rows the old installer wrote for these files; do not edit by hand.
 */
final class SampleCor2AWhiteLight extends SampleSeed
{
    protected string $tar = 'COR2-A_white-light';

    protected array $columns = ['filepath', 'filename', 'date', 'date_end', 'sourceId', 'scale', 'width', 'height', 'refPixelX', 'refPixelY', 'layeringOrder', 'DSUN_OBS', 'SOLAR_R', 'RADIUS', 'CDELT1', 'CDELT2', 'CRVAL1', 'CRVAL2', 'CRPIX1', 'CRPIX2', 'XCEN', 'YCEN', 'CROTA1', 'process', 'groupOne', 'groupTwo', 'groupThree'];

    protected array $rows = [
        ['/COR2-A/2024/10/08/white-light', '2024_10_08__01_23_30_005__STEREO-A_SECCHI_COR2_white-light.jp2', '2024-10-08 01:23:30', null, 29, 14.1596, 2048, 2048, 1016.75, 1024.04, 3, 144098000000, 0, 0, 14.7, 14.7, 0, 0, 1016.75, 1024.04, 99.2472, -7.87221, 0, 1, 0, 0, 0],
        ['/COR2-A/2024/10/08/white-light', '2024_10_08__01_38_30_005__STEREO-A_SECCHI_COR2_white-light.jp2', '2024-10-08 01:38:30', null, 29, 14.1596, 2048, 2048, 1016.86, 1023.99, 3, 144098000000, 0, 0, 14.7, 14.7, 0, 0, 1016.86, 1023.99, 97.5504, -7.16375, 0, 1, 0, 0, 0],
        ['/COR2-A/2024/10/08/white-light', '2024_10_08__01_53_30_005__STEREO-A_SECCHI_COR2_white-light.jp2', '2024-10-08 01:53:30', null, 29, 14.1596, 2048, 2048, 1016.82, 1023.97, 3, 144098000000, 0, 0, 14.7, 14.7, 0, 0, 1016.82, 1023.97, 98.2327, -6.87331, 0, 1, 0, 0, 0],
    ];
}
