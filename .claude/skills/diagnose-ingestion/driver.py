#!/usr/bin/env python3
"""
Compare the latest JP2 files available upstream (as defined by an hvpull data
server in install/helioviewer/hvpull/servers/<source>.py) against the latest
files present on Helioviewer (https://helioviewer.org/jp2 by default).

Stdlib only. The real DataServer classes are imported straight from the repo so
the upstream URLs/directory layout always match what the downloader uses.

Usage:
    python3 .claude/skills/diagnose-ingestion/driver.py <source> [--days N] [--json]
    python3 .claude/skills/diagnose-ingestion/driver.py --list
Exit codes: 0 = report printed, 2 = unknown source (candidates printed), 1 = error.
"""
import argparse
import concurrent.futures
import datetime as dt
import importlib
import json
import os
import re
import socket
import sys
import time
import types
import urllib.error
import urllib.parse
import urllib.request
from html.parser import HTMLParser

USER_AGENT = "helioviewer-ingest-check/1.0"
TIMEOUT = 30


def find_repo_root():
    d = os.path.dirname(os.path.abspath(__file__))
    while d != "/":
        if os.path.isdir(os.path.join(d, "install", "helioviewer", "hvpull", "servers")):
            return d
        d = os.path.dirname(d)
    sys.exit("Could not locate install/helioviewer/hvpull/servers above " + __file__)


REPO = find_repo_root()
INSTALL_DIR = os.path.join(REPO, "install")
SERVERS_DIR = os.path.join(INSTALL_DIR, "helioviewer", "hvpull", "servers")

# server module -> top-level directories (sunpy nicknames) under helioviewer.org/jp2
# that the ingested files land in (storage path = <nickname>/YYYY/MM/DD/<measurement>/).
HV_DIRS = {
    "lmsal": ["AIA", "HMI"],
    "lmsal2": ["AIA", "HMI"],
    "jsoc": ["AIA", "HMI"],
    "soho": ["EIT", "LASCO-C2", "LASCO-C3"],
    "hv_soho": ["EIT", "LASCO-C2", "LASCO-C3"],
    "stereo": ["EUVI-A", "EUVI-B", "COR1-A", "COR1-B", "COR2-A", "COR2-B"],
    "hv_stereo": ["EUVI-A", "EUVI-B", "COR1-A", "COR1-B", "COR2-A", "COR2-B"],
    "rob": ["SWAP"],
    "uio": ["XRT"],
    "xrt": ["XRT"],
    "kcor": ["KCor"],
    "hv_kcor": ["KCor"],
    "solar_orbiter": ["FSI", "HRI_EUV", "HRI_LYA"],
    "solohi": ["HI"],
    "spice": ["SPICE"],
    "suvi": ["SUVI"],
    "iris": ["SJI"],
    "hv_iris": ["SJI"],
    "halpha": ["NSO-GONG", "H-alpha"],
    "hv_rhessi": ["RHESSI"],
    "punch": ["PUNCH"],
    "ccor1": ["CCOR-1"],
    "ccor2": ["CCOR-2"],
    "trace": ["TRACE"],
}

STATS = {"requests": 0, "errors": 0, "denied": {}}


# --------------------------------------------------------------------------- #
# Importing the server classes without the heavy hvpull package __init__s
# (they pull in numpy/sunpy/mysql via net.daemon).
# --------------------------------------------------------------------------- #
def _install_requests_shim():
    try:
        import requests  # noqa: F401
        return
    except ImportError:
        pass
    shim = types.ModuleType("requests")

    class RequestException(IOError):
        pass

    class _Resp:
        def __init__(self, status, content):
            self.status_code, self.content = status, content

        def raise_for_status(self):
            if self.status_code >= 400:
                raise RequestException("HTTP %d" % self.status_code)

    def get(url, *a, **kw):
        try:
            STATS["requests"] += 1
            req = urllib.request.Request(url, headers={"User-Agent": USER_AGENT})
            with urllib.request.urlopen(req, timeout=TIMEOUT) as r:
                return _Resp(r.status, r.read())
        except urllib.error.HTTPError as e:
            if e.code != 404:
                STATS["denied"].setdefault(e.code, url)
            return _Resp(e.code, b"")
        except (urllib.error.URLError, socket.timeout) as e:
            raise RequestException(str(e))

    shim.get, shim.RequestException = get, RequestException
    sys.modules["requests"] = shim


def load_server(module_name):
    _install_requests_shim()
    for pkg, path in (("helioviewer", os.path.join(INSTALL_DIR, "helioviewer")),
                      ("helioviewer.hvpull", os.path.join(INSTALL_DIR, "helioviewer", "hvpull"))):
        if pkg not in sys.modules:
            m = types.ModuleType(pkg)
            m.__path__ = [path]
            sys.modules[pkg] = m
    mod = importlib.import_module("helioviewer.hvpull.servers." + module_name)
    base = importlib.import_module("helioviewer.hvpull.servers")
    classes = [v for v in vars(mod).values()
               if isinstance(v, type) and issubclass(v, base.DataServer)
               and v.__module__ == mod.__name__]
    if not classes:
        raise RuntimeError("No DataServer subclass defined in %s.py" % module_name)
    return classes[0](), base


def available_sources():
    return sorted(f[:-3] for f in os.listdir(SERVERS_DIR)
                  if f.endswith(".py") and f != "__init__.py")


def resolve_source(name):
    """Return module name or None. Tolerates case and -/_/space differences only."""
    srcs = available_sources()
    norm = lambda s: re.sub(r"[-_\s]", "", s.lower())
    if name.lower() in srcs:
        return name.lower()
    hits = [s for s in srcs if norm(s) == norm(name)]
    return hits[0] if len(hits) == 1 else None


def candidate_sources(name):
    """Server modules whose source text or HV directory list mentions `name`."""
    term = re.sub(r"[-_\s]", "", name.lower())
    out = {}
    for s in available_sources():
        if any(re.sub(r"[-_\s]", "", d.lower()) == term for d in HV_DIRS.get(s, [])):
            out[s] = "stores into helioviewer.org/jp2/%s" % next(
                d for d in HV_DIRS[s] if re.sub(r"[-_\s]", "", d.lower()) == term)
            continue
        with open(os.path.join(SERVERS_DIR, s + ".py")) as fh:
            text = fh.read()
        if term and term in re.sub(r"[-_\s]", "", text.lower()):
            out[s] = "mentions '%s' in %s.py" % (name, s)
    return out


# --------------------------------------------------------------------------- #
# Directory listing helpers
# --------------------------------------------------------------------------- #
class _Hrefs(HTMLParser):
    def __init__(self):
        super().__init__()
        self.hrefs = []

    def handle_starttag(self, tag, attrs):
        for k, v in attrs:
            if k == "href" and v:
                self.hrefs.append(v)


def list_dir(url):
    """Return the child entries (relative hrefs) of an index page or local dir.
    Missing directories return []. Network errors are retried then return None."""
    if not url.startswith("http"):
        if not os.path.isdir(url):
            return []
        return [e + ("/" if os.path.isdir(os.path.join(url, e)) else "") for e in os.listdir(url)]
    if not url.endswith("/"):
        url += "/"
    for attempt in range(2):
        try:
            STATS["requests"] += 1
            req = urllib.request.Request(url, headers={"User-Agent": USER_AGENT})
            with urllib.request.urlopen(req, timeout=TIMEOUT) as r:
                body = r.read().decode(r.headers.get_content_charset() or "utf-8", "replace")
            p = _Hrefs()
            p.feed(body)
            return [h for h in p.hrefs
                    if not h.startswith(("?", "/", "#", "http:", "https:", "mailto:"))
                    and h not in ("../", "..", "./")]
        except urllib.error.HTTPError as e:
            if e.code in (403, 404, 410):
                # 404 is normal (date dirs that don't exist yet); 403 usually isn't.
                if e.code != 404:
                    STATS["denied"].setdefault(e.code, url)
                return []
            err = e
        except (urllib.error.URLError, socket.timeout, ConnectionError) as e:
            err = e
        time.sleep(1 + attempt * 2)
    STATS["errors"] += 1
    sys.stderr.write("WARN: failed to list %s: %s\n" % (url, err))
    return None


def http_status(url):
    if not url.startswith("http"):
        return "local path %s" % ("exists" if os.path.isdir(url) else "missing")
    try:
        req = urllib.request.Request(url, headers={"User-Agent": USER_AGENT})
        with urllib.request.urlopen(req, timeout=TIMEOUT) as r:
            return "HTTP %d, no links" % r.status
    except urllib.error.HTTPError as e:
        return "HTTP %d" % e.code
    except Exception as e:
        return str(e)


def join(base, child):
    if not base.startswith("http"):
        return os.path.join(base, child)
    return base.rstrip("/") + "/" + child


# --------------------------------------------------------------------------- #
# Filename signature: the filename with its timestamp(s) removed. Files keep
# their upstream basename when ingested, so equal signatures == same child source.
# --------------------------------------------------------------------------- #
_TS = re.compile(r"\d+(?:[_T\-:.]+\d+)*")


def signature(filename):
    def repl(m):
        return "#" if sum(c.isdigit() for c in m.group(0)) >= 8 else m.group(0)
    name = urllib.parse.unquote(os.path.basename(filename))
    return _TS.sub(repl, name)


def file_time(server, base, url):
    for fn in (server.get_datetime_from_file, base.get_datetime_from_file):
        try:
            return fn(url)
        except Exception:
            continue
    return None


def strip_dates(rel):
    """'AIA/2026/12/22/1600' -> 'AIA/1600', 'suvi_fe094/2026/12' -> 'suvi_fe094',
    '20261222' -> ''. Only date-shaped path runs are removed, not measurements."""
    path = "/" + rel.strip("/") + "/"
    y = r"(?:19|20)\d{2}"
    for pat in (y + r"/\d{2}/\d{2}", y + r"\d{4}", y + r"/\d{2}"):
        path = re.sub(r"/" + pat + r"(?=/)", "", path)
    return path.strip("/")


# --------------------------------------------------------------------------- #
# Upstream scan
# --------------------------------------------------------------------------- #
def scan_upstream(server, base, start, end, workers):
    dirs = list(dict.fromkeys(server.compute_directories(start, end)))
    latest = {}  # signature -> dict
    unparsed = 0

    def work(d):
        entries = list_dir(d)
        return d, entries

    with concurrent.futures.ThreadPoolExecutor(workers) as ex:
        for d, entries in ex.map(work, dirs):
            if not entries:
                continue
            for e in entries:
                if not e.lower().endswith(".jp2"):
                    continue
                url = join(d, e)
                try:
                    if not server.filter(url):
                        continue
                except Exception:
                    pass
                t = file_time(server, base, url)
                if t is None:
                    unparsed += 1
                    continue
                sig = signature(e)
                cur = latest.get(sig)
                if cur is None or t > cur["time"]:
                    rel = d[len(server.uri):] if d.startswith(server.uri) else d
                    latest[sig] = {"time": t, "file": urllib.parse.unquote(e), "url": url,
                                   "label": strip_dates(rel)}
    return latest, len(dirs), unparsed


# --------------------------------------------------------------------------- #
# Helioviewer scan
# --------------------------------------------------------------------------- #
def iter_day_dirs(root, years):
    """Yield (date, url) for <root>/YYYY/MM/DD newest first, lazily."""
    for y in sorted((h.strip("/") for h in years if re.fullmatch(r"\d{4}/?", h)), reverse=True):
        months = list_dir(join(root, y)) or []
        for m in sorted((h.strip("/") for h in months if re.fullmatch(r"\d{2}/?", h)), reverse=True):
            days = list_dir(join(join(root, y), m)) or []
            for d in sorted((h.strip("/") for h in days if re.fullmatch(r"\d{2}/?", h)), reverse=True):
                try:
                    date = dt.date(int(y), int(m), int(d))
                except ValueError:
                    continue
                yield date, "%s/%s/%s/%s" % (root.rstrip("/"), y, m, d)


def collect_files(url, ex):
    """Breadth-first collect .jp2 URLs under a day dir (measurement / filter subdirs).
    No nested pool waits, so it cannot deadlock the executor."""
    files, frontier, depth = [], [url], 0
    while frontier and depth <= 3:
        nxt = []
        for d, entries in zip(frontier, ex.map(list_dir, frontier)):
            for e in entries or []:
                if e.lower().endswith(".jp2"):
                    files.append(join(d, e))
                elif e.endswith("/"):
                    nxt.append(join(d, e.rstrip("/")))
        frontier, depth = nxt, depth + 1
    return files


def scan_helioviewer(server, base, hv_url, nicknames, window_start, max_days, up, workers):
    """Walk all nicknames' day directories newest-first in lockstep (one day per
    nickname per round). Only existing day dirs are visited, so finding the newest
    day is cheap no matter how old it is. Per nickname, keep walking while:
      - it has not produced a single file yet, or
      - we are still inside the upstream window, or
      - some upstream child is unmatched and we are within max_days before
        that child's newest upstream file."""
    latest = {}
    missing_roots, walkers, found = [], {}, set()
    for nick in nicknames:
        root = join(hv_url, urllib.parse.quote(nick))
        years = list_dir(root)
        if not years:
            missing_roots.append(nick)
            continue
        walkers[nick] = iter_day_dirs(root, years)
    with concurrent.futures.ThreadPoolExecutor(workers) as ex:
        while walkers:
            for nick in list(walkers):
                date, day_url = next(walkers[nick], (None, None))
                unmatched = [up[k]["time"] for k in up if k not in latest]
                floor = (min(unmatched) - dt.timedelta(days=max_days)).date() if unmatched else None
                keep = date is not None and (
                    nick not in found or date >= window_start.date()
                    or (floor is not None and date >= floor))
                if not keep:
                    del walkers[nick]
                    continue
                files = collect_files(day_url, ex)
                if files:
                    found.add(nick)
                for f in files:
                    t = file_time(server, base, f)
                    if t is None:
                        continue
                    sig = signature(f)
                    cur = latest.get(sig)
                    if cur is None or t > cur["time"]:
                        rel = os.path.dirname(f)[len(hv_url.rstrip("/")) + 1:]
                        latest[sig] = {"time": t, "file": urllib.parse.unquote(os.path.basename(f)),
                                       "url": f, "label": urllib.parse.unquote(strip_dates(rel))}
    return latest, missing_roots


# --------------------------------------------------------------------------- #
# Report
# --------------------------------------------------------------------------- #
def fmt_td(td):
    if td is None:
        return "-"
    s = int(td.total_seconds())
    sign = "-" if s < 0 else ""
    s = abs(s)
    d, s = divmod(s, 86400)
    h, s = divmod(s, 3600)
    m = s // 60
    if d:
        return "%s%dd%02dh" % (sign, d, h)
    if h:
        return "%s%dh%02dm" % (sign, h, m)
    return "%s%dm" % (sign, m)


def verdict(up, hv, now, tolerance, stale):
    if up is None and hv is None:
        return "NO DATA"
    if up is None:
        return "UPSTREAM: none in scan window"
    if hv is None:
        return "LOCAL: never found on Helioviewer"
    lag = up["time"] - hv["time"]
    if lag > tolerance:
        return "LOCAL: Helioviewer behind upstream"
    if now - up["time"] > stale:
        return "UPSTREAM: stale (HV in sync)"
    return "OK"


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("source", nargs="?", help="server module name, i.e. <source>.py in hvpull/servers")
    ap.add_argument("--days", type=float, default=3, help="upstream look-back window in days (default 3)")
    ap.add_argument("--hv-max-days", type=int, default=14,
                    help="for upstream children not yet found on Helioviewer, search this many days "
                         "before their newest upstream file (default 14)")
    ap.add_argument("--hv-url", default="https://helioviewer.org/jp2", help="Helioviewer jp2 root")
    ap.add_argument("--hv-dir", action="append",
                    help="Helioviewer top-level dir(s) to scan; overrides the built-in map (repeatable)")
    ap.add_argument("--tolerance-min", type=float,
                    help="allowed HV lag behind upstream before flagging LOCAL (default max(60, 3*pause))")
    ap.add_argument("--stale-hours", type=float, default=6,
                    help="upstream newest file older than this is flagged stale (default 6)")
    ap.add_argument("--workers", type=int, default=12)
    ap.add_argument("--json", action="store_true", help="emit JSON instead of a table")
    ap.add_argument("--list", action="store_true", help="list server modules, upstream URIs and HV dirs")
    a = ap.parse_args()

    if a.list:
        for s in available_sources():
            try:
                srv, _ = load_server(s)
                uri = srv.uri
            except Exception as e:  # local.py needs LOCAL_DATA_DIR, etc.
                uri = "(%s)" % e
            print("%-14s %-75s %s" % (s, uri, ",".join(HV_DIRS.get(s, ["?"]))))
        return 0

    if not a.source:
        ap.error("source is required (or use --list)")

    module = resolve_source(a.source)
    if module is None:
        print("UNKNOWN SOURCE: no %s.py in %s" % (a.source, os.path.relpath(SERVERS_DIR, REPO)))
        cands = candidate_sources(a.source)
        if cands:
            print("Likely parent server modules:")
            for k, v in cands.items():
                print("  %-14s %s" % (k, v))
        print("All server modules: " + " ".join(available_sources()))
        return 2

    server, base = load_server(module)
    nicknames = a.hv_dir or HV_DIRS.get(module)
    if not nicknames:
        print("No Helioviewer directory mapping for '%s'; pass --hv-dir <NICKNAME> "
              "(see %s/)" % (module, a.hv_url))
        return 2

    now = dt.datetime.now(dt.timezone.utc).replace(tzinfo=None).replace(microsecond=0)
    start = now - dt.timedelta(days=a.days)
    pause_min = server.pause.total_seconds() / 60
    tolerance = dt.timedelta(minutes=a.tolerance_min if a.tolerance_min is not None
                             else max(60, 3 * pause_min))
    stale = dt.timedelta(hours=a.stale_hours)

    t0 = time.time()
    # Probe the upstream root itself: a 403/5xx/timeout here is the clearest
    # "upstream (or our access to it) is broken" signal.
    root_entries = list_dir(server.uri)
    if root_entries:
        root_status = "OK (%d entries)" % len(root_entries)
    elif root_entries is None:
        root_status = "UNREACHABLE (timeout/connection error)"
    else:
        root_status = "EMPTY/DENIED (%s)" % http_status(server.uri)

    if root_entries is None:
        # Root timed out / refused: scanning hundreds of date dirs would just
        # time out one by one. Report upstream as unreachable instead.
        sys.stderr.write("Upstream root unreachable; skipping upstream scan\n")
        up, ndirs, unparsed = {}, 0, 0
    else:
        up, ndirs, unparsed = scan_upstream(server, base, start, now, a.workers)
    widened = False
    # Nothing upstream in the window: widen step by step (scanning only the newly
    # added range) so the report still shows when upstream last had data.
    for wider in [d for d in (14, 60, 180, 365) if d > a.days]:
        if up or not root_entries or STATS["errors"]:
            break
        new_start = now - dt.timedelta(days=wider)
        n_new = len(server.compute_directories(new_start, start))
        if n_new > 3000:
            sys.stderr.write("Not widening to %d days: %d directories is too many\n" % (wider, n_new))
            break
        sys.stderr.write("No upstream files in last %g day(s); widening to %d days\n" % (a.days, wider))
        more, nd, unp = scan_upstream(server, base, new_start, start, a.workers)
        up.update(more)
        ndirs, unparsed = ndirs + nd, unparsed + unp
        a.days, start, widened = wider, new_start, True
    up_denied = dict(STATS["denied"])
    STATS["denied"].clear()

    hv, missing_roots = scan_helioviewer(server, base, a.hv_url, nicknames, start,
                                         a.hv_max_days, up, a.workers)
    hv_denied = dict(STATS["denied"])
    elapsed = time.time() - t0

    rows = []
    for sig in sorted(set(up) | set(hv), key=lambda s: ((hv.get(s) or up.get(s))["label"], s)):
        u, h = up.get(sig), hv.get(sig)
        rows.append({
            "child": (h or u)["label"] or sig,
            "signature": sig,
            "upstream_latest": u["time"].isoformat() if u else None,
            "upstream_file": u["file"] if u else None,
            "helioviewer_latest": h["time"].isoformat() if h else None,
            "helioviewer_file": h["file"] if h else None,
            "hv_lag": fmt_td(u["time"] - h["time"]) if u and h else None,
            "upstream_age": fmt_td(now - u["time"]) if u else None,
            "verdict": verdict(u, h, now, tolerance, stale),
        })

    # Several signatures can share a directory (e.g. EUI short/long exposures);
    # disambiguate those rows with the filename signature.
    counts = {}
    for r in rows:
        counts[r["child"]] = counts.get(r["child"], 0) + 1
    for r in rows:
        if counts[r["child"]] > 1:
            r["child"] = "%s (%s)" % (r["child"], r["signature"])

    meta = {
        "source": module, "server_class": type(server).__name__, "upstream_uri": server.uri,
        "helioviewer": a.hv_url, "hv_dirs": nicknames, "hv_dirs_missing": missing_roots,
        "now_utc": now.isoformat(), "window_start": start.isoformat(),
        "upstream_dirs_scanned": ndirs, "upstream_unparsed_files": unparsed,
        "upstream_root": root_status, "upstream_denied": up_denied, "hv_denied": hv_denied,
        "window_widened": widened, "tolerance": fmt_td(tolerance), "stale_after": fmt_td(stale),
        "http_requests": STATS["requests"], "listing_errors": STATS["errors"],
        "elapsed_s": round(elapsed, 1),
    }

    if a.json:
        print(json.dumps({"meta": meta, "rows": rows}, indent=2))
        return 0

    print("Source:      %s (%s.py -> %s)" % (module, module, type(server).__name__))
    print("Upstream:    %s  [root: %s]" % (server.uri, root_status))
    print("Helioviewer: %s/{%s}" % (a.hv_url.rstrip("/"), ",".join(nicknames)))
    print("Now (UTC):   %s   upstream window: last %g day(s)%s, %d dirs scanned"
          % (now, a.days, " (auto-widened: nothing newer)" if widened else "", ndirs))
    print("Thresholds:  LOCAL if HV lags upstream > %s; upstream stale if newest > %s old"
          % (fmt_td(tolerance), fmt_td(stale)))
    for code, url in up_denied.items():
        print("WARNING: upstream returned HTTP %s (e.g. %s)" % (code, url))
    for code, url in hv_denied.items():
        print("WARNING: Helioviewer returned HTTP %s (e.g. %s)" % (code, url))
    if missing_roots:
        print("WARNING: Helioviewer has no directory for: %s" % ", ".join(missing_roots))
    if STATS["errors"]:
        print("WARNING: %d directory listings failed (see stderr) - results may be incomplete"
              % STATS["errors"])
    if unparsed:
        print("WARNING: %d upstream files had unparseable timestamps and were ignored" % unparsed)
    print()
    hdr = ("CHILD SOURCE", "LATEST UPSTREAM (UTC)", "LATEST ON HELIOVIEWER (UTC)", "HV LAG", "UP AGE", "VERDICT")
    table = [hdr] + [(r["child"], (r["upstream_latest"] or "-").replace("T", " "),
                      (r["helioviewer_latest"] or "-").replace("T", " "),
                      r["hv_lag"] or "-", r["upstream_age"] or "-", r["verdict"]) for r in rows]
    widths = [max(len(str(row[i])) for row in table) for i in range(len(hdr))]
    for i, row in enumerate(table):
        print("  ".join(str(c).ljust(widths[j]) for j, c in enumerate(row)).rstrip())
        if i == 0:
            print("  ".join("-" * w for w in widths))
    if not rows:
        print("(no files found upstream or on Helioviewer)")
    print()
    print("Files (signature: upstream newest | helioviewer newest):")
    for r in rows:
        print("  %s: %s | %s" % (r["signature"], r["upstream_file"] or "-", r["helioviewer_file"] or "-"))
    print("\n%d HTTP requests in %.1fs" % (STATS["requests"], elapsed))
    return 0


if __name__ == "__main__":
    sys.exit(main())
