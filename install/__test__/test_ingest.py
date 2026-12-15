"""
End-to-end ingestion tests.

Run ImageRetrievalDaemon.ingest() on real JP2 files and check which date ends
up in the SQL INSERT statements and which folder the file is archived in.

The database cursors are mocked, kdu_transcode is replaced by a file copy, and
metadata validation is skipped, so neither MySQL nor Kakadu is required.
"""
import datetime
import os
import shutil
from types import SimpleNamespace
from unittest.mock import MagicMock

from helioviewer.hvpull.net.daemon import ImageRetrievalDaemon

TEST_DIR = os.path.dirname(__file__)

SPICE_FIXTURE = os.path.join(
    TEST_DIR, "__tdata__",
    "solo_L4_spice-n-ras_20231202T061922_218104664-000-DR6_7_0.jp2",
)
AIA_FIXTURE = os.path.join(
    TEST_DIR, "..", "helioviewer", "__test__", "__tdata__",
    "2024_04_16__11_15_41_129__SDO_AIA_AIA_304.jp2",
)


def _ingest(tmp_path, monkeypatch, fixture_path, datasource_row):
    """
    Run daemon.ingest() on a copy of fixture_path.

    datasource_row is the single row returned by the mocked datasource query,
    in the shape expected by helioviewer.db.get_datasources:
    (id, enabled, a_name, b_name, c_name, d_name, e_name)
    """
    filename = os.path.basename(fixture_path)
    incoming = tmp_path / "incoming"
    archive = tmp_path / "archive"
    quarantine = tmp_path / "quarantine"
    for d in (incoming, archive, quarantine):
        d.mkdir()
    incoming_file = incoming / filename
    shutil.copy(fixture_path, incoming_file)

    # Skip __init__ so no database connection is opened.
    daemon = ImageRetrievalDaemon.__new__(ImageRetrievalDaemon)
    daemon.incoming = str(incoming)
    daemon.quarantine = str(quarantine)
    daemon.image_archive = str(archive)
    daemon.kdu_transcode = "kdu_transcode"
    daemon._db = MagicMock()
    daemon._cursor = MagicMock()
    daemon._cursor_v2 = MagicMock()
    daemon._cursor.fetchall.return_value = [datasource_row]

    def fake_transcode(kdu_transcode, filepath, cprecincts=None):
        transcoded = filepath + ".tmp.jp2"
        shutil.copy(filepath, transcoded)
        return transcoded

    transcode_mock = MagicMock(side_effect=fake_transcode)
    monkeypatch.setattr("helioviewer.hvpull.net.daemon.transcode", transcode_mock)
    validate_mock = MagicMock()
    monkeypatch.setattr(daemon, "_validate", validate_mock)
    monkeypatch.setattr(
        daemon,
        "create_image_directory",
        lambda p: os.makedirs(p, exist_ok=True),
    )

    daemon.ingest([f"https://example.com/jp2/{filename}"])

    validate_mock.assert_called_once()
    transcode_mock.assert_called_once()
    assert transcode_mock.call_args.args[1] == str(incoming_file)
    assert not incoming_file.exists()
    assert list(quarantine.iterdir()) == []

    return SimpleNamespace(
        filename=filename,
        archive=archive,
        params=validate_mock.call_args.args[0],
        transcode=transcode_mock,
        data_query=_find_insert(daemon._cursor, "INSERT IGNORE INTO data"),
        images_query=_find_insert(daemon._cursor_v2, "INSERT IGNORE INTO images"),
    )


def _find_insert(cursor, prefix):
    queries = [
        c.args[0] for c in cursor.execute.call_args_list
        if c.args and isinstance(c.args[0], str) and c.args[0].startswith(prefix)
    ]
    assert len(queries) == 1, f"Expected exactly one '{prefix}' query, got {queries}"
    return queries[0]


def test_spice_ingest_inserts_date_avg(tmp_path, monkeypatch):
    # Values read from the fixture header. Hardcoded on purpose so the test
    # does not depend on the parser it is checking.
    expected_date_avg = "2023-12-02T07:55:51.140"
    date_obs = "2023-12-02T06:19:22.331"
    source_id = 602

    result = _ingest(
        tmp_path, monkeypatch, SPICE_FIXTURE,
        (source_id, 1, "Solar_Orbiter", "SPICE", "intensity", "O VI 103.19 nm", None),
    )

    # The parsed image params carry DATE-AVG
    assert result.params["date"].isot == expected_date_avg

    # Helioviewer v3 "data" and v2 "images" inserts use DATE-AVG
    assert f"'{expected_date_avg}'" in result.data_query
    assert date_obs not in result.data_query
    assert f", {source_id}," in result.data_query
    assert f"'{expected_date_avg}'" in result.images_query
    assert date_obs not in result.images_query

    # The archive folder is computed from the scan start (DATE-OBS).
    # The top-level folder is sunpy's GenericMap nickname, which for SPICE is
    # the detector name.
    storage_path = os.path.join("LW", "2023", "12", "02", "intensity")
    assert (result.archive / storage_path / result.filename).is_file()


def test_aia_ingest_uses_filename_date(tmp_path, monkeypatch):
    source_id = 13  # SDO AIA 304

    result = _ingest(
        tmp_path, monkeypatch, AIA_FIXTURE,
        (source_id, 1, "SDO", "AIA", "304", None, None),
    )

    # Expected date comes from the filename, e.g. 2024_04_16__11_15_41_129__...
    day, time_of_day = result.filename.split("__")[:2]
    stamp = datetime.datetime.strptime(f"{day}__{time_of_day}", "%Y_%m_%d__%H_%M_%S_%f")
    expected_date = stamp.isoformat(timespec="milliseconds")
    assert expected_date == "2024-04-16T11:15:41.129"

    assert result.params["date"].isot == expected_date
    assert f"'{expected_date}'" in result.data_query
    assert f", {source_id}," in result.data_query
    assert f"'{expected_date}'" in result.images_query

    # AIA is transcoded with 128x128 precincts
    assert result.transcode.call_args.kwargs["cprecincts"] == [128, 128]

    storage_path = os.path.join("AIA", "2024", "04", "16", "304")
    assert (result.archive / storage_path / result.filename).is_file()
