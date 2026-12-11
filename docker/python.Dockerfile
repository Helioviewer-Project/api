FROM python:3.14-slim

# Install build dependencies including gfortran, cmake, and OpenBLAS for scipy
COPY install/kakadu/Kakadu_v6_4_1-00781N_Linux-64-bit-Compiled.tar.gz kdu.tar.gz
# The only list of python packages: install/test_requirements.txt (Dependabot reads the same file)
COPY install/test_requirements.txt /tmp/requirements.txt
RUN apt-get update && apt-get install -y --no-install-recommends \
    gfortran \
    cmake \
    libopenblas-dev \
    expect \
    mariadb-client \
    && rm -rf /var/lib/apt/lists/* \
    && tar xzf kdu.tar.gz -C /tmp \
    && cp /tmp/bin/* /bin \
    && cp /tmp/lib/* /lib \
    && mv /tmp/bin/* /usr/local/bin \
    && mv /tmp/lib/* /usr/local/lib \
    && pip install --no-cache-dir -r /tmp/requirements.txt

ENTRYPOINT [ "python" ]
