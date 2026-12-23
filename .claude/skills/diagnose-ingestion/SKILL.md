---
name: diagnose-ingestion
description: Diagnose whether a Helioviewer data ingestion problem (images missing, data not updating, source behind or stale) is a local issue or an upstream issue. Compares the newest JP2 files at the upstream server defined in install/helioviewer/hvpull/servers/<source>.py against the newest files on helioviewer.org/jp2, and reports each child source (AIA 171, LASCO-C2, FSI 174, ...). Use when asked to check, diagnose, debug, or compare ingestion, upstream vs Helioviewer, data lag, or "why is <instrument> not updating".
---

# Diagnose ingestion: local vs upstream

Paths are relative to the repo root (`api/`). The tool is a stdlib-only Python driver:
`.claude/skills/diagnose-ingestion/driver.py`. It imports the real `DataServer`
class from `install/helioviewer/hvpull/servers/<source>.py`. That way it lists exactly the
upstream directories hvpull scans (`compute_directories`), applies the server's `filter()` and
`get_datetime_from_file()`, then walks `https://helioviewer.org/jp2/<NICKNAME>/YYYY/MM/DD/<measurement>/`
and matches files between the two sides.

No install is needed. It was tested with Homebrew `python3` 3.14 and needs no third-party packages (`requests`, numpy, and sunpy are not used).

## Workflow (agent path)

### 1. Resolve the source to a server module

Run the driver with whatever the user said. If `<name>.py` exists, it runs right away. Case and
`-`/`_` are ignored, so `CCOR-2` resolves to `ccor2.py`.

```bash
python3 .claude/skills/diagnose-ingestion/driver.py AIA
```
```
UNKNOWN SOURCE: no AIA.py in install/helioviewer/hvpull/servers
Likely parent server modules:
  jsoc           stores into helioviewer.org/jp2/AIA
  lmsal          stores into helioviewer.org/jp2/AIA
  lmsal2         stores into helioviewer.org/jp2/AIA
All server modules: ccor1 ccor2 halpha hv ... xrt
```

**Exit code 2 = no `<source>.py`.** The name is usually a child source inside a parent server.
**Ask the user** (AskUserQuestion) which `.py` file the data comes from. Use the "Likely parent
server modules" as options, at most 4. Do not guess. Then re-run with the module they pick.
`--list` prints every module with its upstream URI and the Helioviewer dirs it maps to:

```bash
python3 .claude/skills/diagnose-ingestion/driver.py --list
```

Open `install/helioviewer/hvpull/servers/<source>.py` when you need to explain where the upstream
data lives (the `DataServer.__init__` URI plus `compute_directories`).

### 2. Run the comparison

```bash
python3 .claude/skills/diagnose-ingestion/driver.py lmsal            # default: last 3 days upstream
python3 .claude/skills/diagnose-ingestion/driver.py soho --days 1    # smaller window = faster
python3 .claude/skills/diagnose-ingestion/driver.py rob --json       # machine-readable
```

Real output (2026-12-22):
```
Source:      lmsal (lmsal.py -> LMSALDataServer)
Upstream:    http://sdowww.lmsal.com/sdomedia/hv_jp2kwrite/v0.8/jp2/  [root: OK (3 entries)]
Helioviewer: https://helioviewer.org/jp2/{AIA,HMI}
Now (UTC):   2026-12-22 15:05:01   upstream window: last 3 day(s), 48 dirs scanned
Thresholds:  LOCAL if HV lags upstream > 1h00m; upstream stale if newest > 6h00m old

CHILD SOURCE     LATEST UPSTREAM (UTC)  LATEST ON HELIOVIEWER (UTC)  HV LAG  UP AGE  VERDICT
AIA/131          2026-12-22 07:11:42    2026-12-22 07:11:42          0m      7h53m   UPSTREAM: stale (HV in sync)
AIA/1700         2026-12-22 14:48:52    2026-12-22 14:33:40          15m     16m     OK
...
HMI/magnetogram  2026-12-22 12:40:52    2026-12-22 11:55:52          45m     2h24m   OK
```
After the table comes a `Files` section listing the newest filename on each side for every child.

Typical runtime is 2–20 s. STEREO or XRT can take about 70 s (600+ listings). UIO takes longer.

### 3. Report to the user

For **each child source**, give the latest upstream timestamp, the latest Helioviewer timestamp,
and the verdict. Then give one overall conclusion. Verdicts:

| Verdict | Meaning | Next step |
|---|---|---|
| `OK` | HV within tolerance of upstream, upstream fresh | Nothing wrong at the file level |
| `UPSTREAM: stale (HV in sync)` | HV has everything upstream has; upstream itself hasn't produced new files for > `--stale-hours` | Provider-side delay; contact data provider |
| `UPSTREAM: none in scan window` | Child exists on HV but upstream has no files in the (possibly widened) window | Upstream stopped/moved; check the header for root `403`/`404`/`UNREACHABLE` |
| `LOCAL: Helioviewer behind upstream` | Upstream has newer files than HV by > tolerance (`max(60m, 3×pause)`) | hvpull not downloading/ingesting; re-run once after one `pause` (it can be transient), then check hvpull logs |
| `LOCAL: never found on Helioviewer` | Upstream file pattern never seen under the mapped HV dirs | New product not ingested, **or** HV_DIRS mapping gap (see Gotchas) |

The header `[root: ...]` and `WARNING:` lines matter as much as the table. `root: EMPTY/DENIED (HTTP 403)`
(IRIS today) and `UNREACHABLE` (SPICE today) mean the upstream server is the problem. That can
also be our IP being blocked, so mention that possibility.

### 4. Optional: file on disk but not in the viewer?

The driver checks the file archive only. If HV has the file but the viewer doesn't show it, check the
database's latest date per source (`end`):

```bash
curl -s -m 60 "https://api.helioviewer.org/v2/getDataSources/?verbose=true" | python3 -c "
import json,sys
def walk(n,path):
    if isinstance(n,dict) and 'sourceId' in n: print(n['sourceId'], ' / '.join(path), n.get('end'))
    elif isinstance(n,dict):
        for k,v in n.items(): walk(v,path+[k])
walk(json.load(sys.stdin),[])" | grep -i "LASCO"
```
```
4 SOHO / children / LASCO / children / C2 / children / white-light 2026-12-22 14:24:33
5 SOHO / children / LASCO / children / C3 / children / white-light 2026-12-22 14:18:10
```
If the DB `end` < the newest file on `/jp2`, the problem is DB insertion (`process_jp2_images`), not download.
Sources that are not enabled by default (CCOR-1, for example) do not appear in this output.

## Options

`--days N` upstream window (default 3) · `--hv-max-days N` how far before an unmatched child's newest
upstream file to keep searching HV (default 14) · `--hv-dir NICK` (repeatable) override the HV dirs ·
`--hv-url URL` compare against a mirror instead of helioviewer.org · `--tolerance-min`, `--stale-hours`
verdict thresholds · `--json`.

## How matching works (read before changing the driver)

- hvpull keeps the **upstream basename** when it archives a file (`net/daemon.py: ingest`). The driver
  strips the timestamp from each filename to get a *signature*, for example
  `#__SDO_AIA_AIA_171.jp2` or `solo_L3_eui-fsi174-image_#_V01.jp2`. Same signature on both sides means
  same child source. The child label comes from the HV directory with the date removed (`AIA/171`,
  `XRT/Al_poly/Open`). If several signatures share a directory, the label gets the signature appended.
- Which HV top-level dirs belong to which server is a static `HV_DIRS` map at the top of `driver.py`.
  These are sunpy nicknames from `jp2parser.get_storage_suffix`.
- The HV walk only visits day dirs that exist, so finding "newest on HV" is cheap even when it's months old.

## Gotchas

- **The driver uses the checked-out server files, not production.** On this branch
  `solar_orbiter.py` was locally edited to EUI release 7.0, so `solar_orbiter` reports
  `FSI/174 ... LOCAL: Helioviewer behind upstream` (HV ends 2025-01-31, release 7.0 runs to 2026-08).
  That is correct for the branch, but production hvpull still uses the old URL. Run `git diff install/helioviewer/hvpull/servers/`
  before blaming production.
- **`LOCAL` can be transient.** SOHO LASCO showed `4h36m` behind. Four minutes later it was `0m` because hvpull
  downloads in batches. Re-run after the server's `pause` before calling it a local outage.
- **`LOCAL: never found` on every row plus `WARNING: Helioviewer has no directory for: X`** means HV
  has no such dir. Today that is true for `CCOR-2` (not yet ingested) and `SPICE`. It is also what a missing
  or wrong `HV_DIRS` entry looks like (e.g. `jsoc --hv-dir HMI` shows all AIA rows as never found). For a new
  instrument, add it to `HV_DIRS` (check `curl -sL https://helioviewer.org/jp2/` for the nickname).
- **Sparse sources auto-widen** upstream: 3 → 14 → 60 → 180 → 365 days. Only the newly added range is scanned,
  and widening stops when anything is found. EUI, SoloHI, PUNCH, STEREO, and IRIS need this. Widening is skipped
  if a step needs > 3000 dirs (UIO: 36 filter dirs/day), if the root listing is empty or denied, or if any listing failed.
- **Unreachable upstream root skips the scan.** SPICE (`helioviewer.ias.u-psud.fr`) times out. Before this
  guard, the run sat for 10+ minutes timing out each date dir. Now it costs about 60 s and says `UNREACHABLE`.
- **`hv_*` servers (hv_soho, hv_stereo, hv_kcor, ...) pull from helioviewer.org itself.** They exist for mirrors.
  Comparing them against helioviewer.org is meaningless. Use `--hv-url https://<mirror>/jp2`.
- **Importing `helioviewer.hvpull.servers` normally fails** (`ModuleNotFoundError: numpy`). The package
  `__init__` imports `net.daemon` → `jp2parser` → numpy/sunpy. The driver stubs the `helioviewer` and
  `helioviewer.hvpull` packages in `sys.modules`. When `requests` is missing it also installs a tiny urllib shim,
  because `iris.py` and `hv.py` call `requests.get`.
- `https://helioviewer.org/jp2/` answers with a 302 redirect to `gs671-suske.ndc.nasa.gov`. urllib follows it.
  Plain `curl` without `-L` shows only the redirect page.
- Measurement dirs like `1600` and `94` look like years and months. Date stripping removes only `YYYY/MM/DD`,
  `YYYYMMDD`, and `YYYY/MM` runs with a 19xx/20xx year. Don't loosen that.

## Troubleshooting

| Symptom | Fix |
|---|---|
| `WARN: failed to list ...: <urlopen error timed out>` on stderr, `N directory listings failed` | Upstream or HV is slow or down. Results are incomplete, so re-run. If it is only the upstream root, the header says `UNREACHABLE`. |
| `UNKNOWN SOURCE`, exit 2 | Expected for child names. Ask the user which module (step 1). |
| `No Helioviewer directory mapping for 'X'` | Server not in `HV_DIRS` (`hv`, `local`). Pass `--hv-dir NICK`. |
| `local` in `--list` shows `(LOCAL_DATA_DIR environment variable is not set)` | `local.py` needs that env var. It only matters on a server with a local drop dir. |
| `(no files found upstream or on Helioviewer)` | Nothing on either side, even after widening. Check the header root status and `--list` URI. |
