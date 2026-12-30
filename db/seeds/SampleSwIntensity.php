<?php
declare(strict_types=1);

require_once __DIR__ . '/../SampleSeed.php';

/**
 * 4 sample images of SW intensity (2024-12-31) from db/sample/SW_intensity.tar.
 * Generated from the rows the old installer wrote for these files; do not edit by hand.
 */
final class SampleSwIntensity extends SampleSeed
{
    protected string $tar = 'SW_intensity';

    protected array $columns = ['filepath', 'filename', 'date', 'date_end', 'sourceId', 'scale', 'width', 'height', 'refPixelX', 'refPixelY', 'layeringOrder', 'DSUN_OBS', 'SOLAR_R', 'RADIUS', 'CDELT1', 'CDELT2', 'CRVAL1', 'CRVAL2', 'CRPIX1', 'CRPIX2', 'XCEN', 'YCEN', 'CROTA1', 'process', 'groupOne', 'groupTwo', 'groupThree'];

    protected array $rows = [
        ['/SW/2024/12/31/intensity', 'solo_L4_spice-n-ras_20241231T061922_301989901-000-DR6_0_0.jp2', '2024-12-31 07:55:51', null, 603, 0.00105991, 192, 609, 96.5, 304.5, 1, 142705000000, 0, 0, 0.00111111, 0.000305, -0.0433334, -0.00690068, 96.5, 304.5, 0, 0, 0, 1, 0, 0, 0],
        ['/SW/2024/12/31/intensity', 'solo_L4_spice-n-ras_20241231T061922_301989901-000-DR6_0_6.jp2', '2024-12-31 07:55:51', null, 605, 0.00105991, 192, 609, 96.5, 304.5, 1, 142705000000, 0, 0, 0.00111111, 0.000305, -0.0433334, -0.00690068, 96.5, 304.5, 0, 0, 0, 1, 0, 0, 0],
        ['/SW/2024/12/31/intensity', 'solo_L4_spice-n-ras_20241231T061922_301989901-000-DR6_3_0.jp2', '2024-12-31 07:55:51', null, 601, 0.00105991, 192, 609, 96.5, 304.5, 1, 142705000000, 0, 0, 0.00111111, 0.000305, -0.0433334, -0.00690068, 96.5, 304.5, 0, 0, 0, 1, 0, 0, 0],
        ['/SW/2024/12/31/intensity', 'solo_L4_spice-n-ras_20241231T061922_301989901-000-DR6_4_6.jp2', '2024-12-31 07:55:51', null, 604, 0.00105991, 192, 609, 96.5, 304.5, 1, 142705000000, 0, 0, 0.00111111, 0.000305, -0.0433334, -0.00690068, 96.5, 304.5, 0, 0, 0, 1, 0, 0, 0],
    ];
}
