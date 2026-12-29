# Python for the api: the hvpull downloaders under supervisord, and the one-off
# commands (install.py, update.py, pytest).
# Build context is the repository root.
FROM python:3.14-slim

COPY install/kakadu/Kakadu_v6_4_1-00781N_Linux-64-bit-Compiled.tar.gz /tmp/kdu.tar.gz
# The only list of python packages: install/test_requirements.txt (Dependabot reads the same file)
COPY install/test_requirements.txt /tmp/requirements.txt
RUN <<EOT
set -e
apt-get update
apt-get install -y --no-install-recommends gfortran cmake libopenblas-dev supervisor
rm -rf /var/lib/apt/lists/*
tar xzf /tmp/kdu.tar.gz -C /tmp
mv /tmp/bin/* /usr/local/bin
mv /tmp/lib/* /usr/local/lib
ldconfig
rm -rf /tmp/kdu.tar.gz /tmp/bin /tmp/lib
pip install --no-cache-dir -r /tmp/requirements.txt
EOT

COPY docker/downloaders/entrypoint.sh /usr/local/bin/entrypoint.sh
COPY docker/downloaders/supervisord.conf docker/downloaders/downloader.conf /etc/supervisor/
RUN chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www/api.helioviewer.org/install
ENTRYPOINT ["entrypoint.sh"]
