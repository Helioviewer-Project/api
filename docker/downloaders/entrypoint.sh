#!/bin/bash
set -e

# With arguments: run them (python install.py ..., bash).
if [ $# -gt 0 ]; then
    exec "$@"
fi

# Without: one supervised downloader per name in DOWNLOADERS (comma separated,
# names from install/helioviewer/hvpull/servers). Empty: nothing to run, the
# service idles.
if [ -z "$DOWNLOADERS" ]; then
    echo "DOWNLOADERS is empty, nothing to run"
    exec sleep infinity
fi

conf=/tmp/supervisord.conf
cat /etc/supervisor/supervisord.conf > $conf
for name in ${DOWNLOADERS//,/ }; do
    echo >> $conf
    sed "s/NAME/$name/g" /etc/supervisor/downloader.conf >> $conf
done
exec supervisord -n -c $conf
