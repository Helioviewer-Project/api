# The movie workers: the php-fpm image plus supervisord and pcntl.
# "php-fpm" is the php-fpm service's image, handed over by docker-compose.yml
# (build.additional_contexts) or by docker build --build-context php-fpm=...
FROM php-fpm
RUN <<EOT
set -e
apt update
apt install -y supervisor
docker-php-ext-configure pcntl
docker-php-ext-install -j$(nproc) pcntl
apt clean
EOT
COPY docker/movies/supervisord.conf /etc/supervisor/supervisord.conf
CMD ["supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]
