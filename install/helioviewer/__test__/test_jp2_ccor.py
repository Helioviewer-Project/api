"""
CCOR-1/2 have no separate Detector level in datasource_property (like EIT/AIA).
jp2parser sets detector == instrument for CCOR, and insert_images skips repeated
leaves, so the datasource tree lookup is observatory -> instrument -> measurement.
"""
from unittest.mock import MagicMock

import pytest

from helioviewer import jp2


def _ccor_image(observatory, instrument):
    img = {
        "filepath": f"/var/www/jp2/{instrument}/2026/12/23/white-light/test.jp2",
        "observatory": observatory,
        "instrument": instrument,
        "detector": instrument,
        "measurement": "white-light",
        "date": "2026-12-23 00:00:00",
    }
    for key in ["scale", "width", "height", "refPixelX", "refPixelY", "layeringOrder",
                "DSUN_OBS", "SOLAR_R", "RADIUS", "CDELT1", "CDELT2", "CRVAL1", "CRVAL2",
                "CRPIX1", "CRPIX2", "XCEN", "YCEN", "CROTA1"]:
        img[key] = 0
    return img


@pytest.mark.parametrize("observatory,instrument,source_id", [
    ("GOES-19", "CCOR1", 132),
    ("SOLAR-1", "CCOR2", 133),
])
def test_insert_images_ccor_skips_detector_level(observatory, instrument, source_id):
    sources = {observatory: {instrument: {"white-light": {"id": source_id, "enabled": True}}}}
    db = MagicMock()
    cursor = MagicMock()

    jp2.insert_images([_ccor_image(observatory, instrument)], sources, "/var/www/jp2", db, cursor, True)

    cursor.execute.assert_called_once()
    query = cursor.execute.call_args[0][0]
    assert query.startswith("INSERT IGNORE INTO data VALUES ")
    assert f"NULL, {source_id}, " in query
