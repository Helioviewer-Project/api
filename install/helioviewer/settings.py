"""The downloader settings.

Every setting has a default here. A variable named HV_<SETTING> in the
environment, or in the .env file at the repository root, overrides it: the same
file and the same names the PHP side reads (src/Config.php).
"""
import os
from dataclasses import dataclass
from urllib.parse import urlparse

from dotenv import load_dotenv

REPO_DIR = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))


@dataclass
class Settings:
    dbHost: str
    dbName: str
    dbUser: str
    dbPass: str
    # a second, Helioviewer v2 database that gets the same rows; empty host = none
    dbHostV2: str
    dbNameV2: str
    dbUserV2: str
    dbPassV2: str
    # the JP2 archive, shared with the api
    jp2Dir: str
    # incoming and quarantine folders and the hvpull log
    workingDir: str
    maxDownloads: int
    kduTranscode: str
    # where the alerts go (an unreachable data server, a full disk); no mail while server
    # or recipient is empty
    emailServer: str
    emailFrom: str
    emailTo: str
    # the address of this installation, the same rule as src/Config.php
    webRootUrl: str


def load(envFile=None):
    """Reads the .env file (the repository root's unless given) and returns the settings.

    Without the file nothing runs: the same stop as src/Config.php on the PHP side.
    """
    envFile = envFile or os.path.join(REPO_DIR, '.env')
    if not os.path.isfile(envFile):
        raise SystemExit("No %s: run  cp .env.example .env  and edit it" % envFile)
    load_dotenv(envFile)
    get = os.environ.get
    webRootUrl = get('HV_WEB_ROOT_URL') or 'http://localhost:%s' % (get('API_PORT') or '8081')
    return Settings(
        dbHost=get('HV_DB_HOST', 'database'),
        dbName=get('HV_DB_NAME', 'helioviewer'),
        dbUser=get('HV_DB_USER', 'helioviewer'),
        dbPass=get('HV_DB_PASS', 'helioviewer'),
        dbHostV2=get('HV_DB_HOST_V2', ''),
        dbNameV2=get('HV_DB_NAME_V2', ''),
        dbUserV2=get('HV_DB_USER_V2', ''),
        dbPassV2=get('HV_DB_PASS_V2', ''),
        jp2Dir=os.path.expanduser(get('HV_JP2_DIR', os.path.join(REPO_DIR, 'jp2'))),
        workingDir=os.path.expanduser(get('HV_HVPULL_WORKING_DIR', '/tmp/hvpull')),
        maxDownloads=int(get('HV_HVPULL_MAX_DOWNLOADS', '2')),
        kduTranscode=os.path.expanduser(get('HV_KDU_TRANSCODE', 'kdu_transcode')),
        emailServer=get('HV_HVPULL_EMAIL_SERVER', ''),
        emailFrom=get('HV_HVPULL_EMAIL_FROM') or 'Helioviewer <helioviewer@%s>' % urlparse(webRootUrl).hostname,
        emailTo=get('HV_HVPULL_EMAIL_TO', ''),
        webRootUrl=webRootUrl,
    )
