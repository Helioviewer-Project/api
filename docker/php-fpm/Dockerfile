# The api: php-fpm on port 9000, with Kakadu, ImageMagick 6, ffmpeg and the PHP
# extensions the code needs. nginx in front of it comes from docker-compose.yml.
# Build context is the repository root.
FROM php:8.2.35-fpm

ENV IMAGEMAGICK_VER=6.9.13-55
ENV FFMPEG_VER=8.1

# Kakadu: kdu_expand and friends
WORKDIR /tmp/kakadu
COPY install/kakadu/Kakadu_v6_4_1-00781N_Linux-64-bit-Compiled.tar.gz kdu.tar.gz
RUN <<EOT
set -e
tar xzf kdu.tar.gz
mv bin/* /usr/local/bin
mv lib/* /usr/lib
cd /
rm -rf /tmp/kakadu
EOT

WORKDIR /tmp
RUN <<EOT
set -e
apt update
apt install -y unzip libpng-dev libjpeg-dev libfreetype-dev libmariadb-dev librsvg2-bin
# When upgrading to ImageMagick 7, remove the trailing "6" from the repo name below (ImageMagick6 -> ImageMagick)
curl -s --output imagemagick.zip https://codeload.github.com/ImageMagick/ImageMagick6/zip/refs/tags/$IMAGEMAGICK_VER
unzip imagemagick.zip
rm imagemagick.zip
cd ImageMagick6-$IMAGEMAGICK_VER && ./configure && make -j$(nproc) && make install && ldconfig
cd ..
rm -rf ImageMagick6-$IMAGEMAGICK_VER
curl --output ffmpeg-$FFMPEG_VER.tar.xz https://ffmpeg.org/releases/ffmpeg-$FFMPEG_VER.tar.xz
tar xf ffmpeg-$FFMPEG_VER.tar.xz
rm ffmpeg-$FFMPEG_VER.tar.xz
cd ffmpeg-$FFMPEG_VER
apt install -y build-essential nasm libx264-dev libvpx-dev
./configure --enable-gpl --enable-libx264 --enable-libvpx
make -j $(nproc)
make install
apt remove -y build-essential nasm
apt clean
cd ..
rm -rf ffmpeg-$FFMPEG_VER
docker-php-ext-configure mysqli
docker-php-ext-configure sockets
docker-php-ext-configure bcmath
docker-php-ext-install -j$(nproc) mysqli sockets bcmath
pecl install redis
pecl install imagick
docker-php-ext-enable redis imagick
EOT

# Phinx (db/migrations, db/seeds) talks to MySQL through PDO
RUN docker-php-ext-install -j$(nproc) pdo_mysql

COPY --from=composer/composer:latest-bin /composer /usr/bin/composer
COPY docker/php-fpm/app.ini /usr/local/etc/php/conf.d/zz-app.ini

WORKDIR /var/www/api.helioviewer.org
