COMPOSE = docker compose
# The stack needs Docker Engine with BuildKit and the compose plugin: additional_contexts
# (a build FROM another service's image) and extends. Older ones fail with odd errors.
DOCKER_MIN = 24.0
COMPOSE_MIN = 2.24
INSTALL_URL = https://docs.docker.com/engine/install/
EXEC = $(COMPOSE) exec php-fpm
PHPUNIT = $(EXEC) vendor/bin/phpunit --bootstrap tests/autoload.php --testdox

# Events-shape migration runners. Dry-run by default; pass APPLY=1 to write.
MIGRATE_EVENTS = $(EXEC) php management/events
APPLY_FLAG = $(if $(APPLY),--apply,)

.PHONY: help deps env up down build install migrate seed logs workers \
        test event-tests regression-tests test-filter test-file shell exec restart-movies db-connect \
        migrate-events migrate-screenshots migrate-movies migrate-client-states requeue-movie

.DEFAULT_GOAL := help

help:
	@echo "Available commands:"
	@echo "  make install               - Fresh checkout: containers up, composer install, migrate, seed"
	@echo "  make up                    - Start the containers (docker compose up -d)"
	@echo "  make down                  - Stop and remove the containers (the volumes stay)"
	@echo "  make build                 - Build the php-fpm, movies and downloaders images"
	@echo "  make migrate               - Apply the pending migrations (db/migrations)"
	@echo "  make seed                  - Run the seeds (db/seeds): reference rows and sample images"
	@echo "  make logs                  - Follow the logs of every container"
	@echo "  make workers               - Status of the movie workers"
	@echo "  make test                  - Run all unit tests"
	@echo "  make event-tests           - Run EventsApi tests"
	@echo "  make regression-tests      - Run regression tests"
	@echo "  make test-filter f=...     - Run tests whose name matches the PHPUnit --filter regex"
	@echo "                               e.g. make test-filter f=testItShouldFallBack"
	@echo "                               e.g. make test-filter f=LegacyEventString"
	@echo "  make test-file p=...       - Run a single test file or directory under tests/unit_tests"
	@echo "                               e.g. make test-file p=tests/unit_tests/validation/LegacyEventStringTest.php"
	@echo "                               e.g. make test-file p=tests/unit_tests/events"
	@echo "  make shell                 - Open bash shell in the php-fpm container"
	@echo "  make exec cmd=\"...\"        - Run a command in the php-fpm container"
	@echo "  make restart-movies        - Restart movies container"
	@echo "  make db-connect            - Open a MySQL shell in the database container"
	@echo "  make deps                  - Check docker and docker compose (every target does)"
	@echo "  make migrate-events        - Events-shape migration, all tables (dry-run)"
	@echo "                               lists unique tree=>shape conversions, writes nothing"
	@echo "                               add APPLY=1 to actually write, e.g. make migrate-events APPLY=1"
	@echo "  make migrate-screenshots   - Only the screenshots table (dry-run; APPLY=1 to write)"
	@echo "  make migrate-movies        - Only the movies table (dry-run; APPLY=1 to write)"
	@echo "  make migrate-client-states - Only the client_states table (dry-run; APPLY=1 to write)"
	@echo "  make requeue-movie id=...  - Rebuild a movie by its public id (force=true)"
	@echo "                               e.g. make requeue-movie id=hl66n"

# Every target starts here: docker and docker compose present, recent enough, the daemon
# reachable. Each failure says what to install and where.
deps:
	@command -v docker >/dev/null 2>&1 || { echo "docker not found: install Docker Engine $(DOCKER_MIN)+ with the compose plugin, see $(INSTALL_URL)"; exit 1; }
	@v=$$(docker version --format '{{.Server.Version}}' 2>/dev/null) || { echo "docker is installed but not reachable: is the daemon running, and are you in the docker group? (sudo usermod -aG docker $$USER, then log in again)"; exit 1; }; \
	  test "$$(printf '%s\n%s\n' "$(DOCKER_MIN)" "$$v" | sort -V | head -n1)" = "$(DOCKER_MIN)" || { echo "docker $$v is too old: this needs $(DOCKER_MIN)+, see $(INSTALL_URL)"; exit 1; }
	@v=$$(docker compose version --short 2>/dev/null) || { echo "docker compose not found: install the compose plugin (package docker-compose-plugin), see $(INSTALL_URL). The old docker-compose v1 command does not do."; exit 1; }; \
	  test "$$(printf '%s\n%s\n' "$(COMPOSE_MIN)" "$$v" | sort -V | head -n1)" = "$(COMPOSE_MIN)" || { echo "docker compose $$v is too old: this needs $(COMPOSE_MIN)+, see $(INSTALL_URL)"; exit 1; }

# Every setting lives in .env (copied from .env.example); compose reads COMPOSE_FILE,
# the ports and the passwords from it, the containers read the rest.
env: deps
	@test -f .env || { echo "No .env: run  cp .env.example .env  and edit it"; exit 1; }

# The archive, the cache and the logs: jp2/, cache/ and log/ of the checkout, or JP2_DIR,
# CACHE_DIR and LOG_DIR of .env. Created here, as you: docker creates a missing one as root.
up: env
	@for v in JP2_DIR=jp2 CACHE_DIR=cache LOG_DIR=log; do \
	    d=$$(sed -n "s/^$${v%%=*}=//p" .env | tail -n1 | tr -d '"'); mkdir -p "$${d:-$${v#*=}}"; done
	$(COMPOSE) up -d

down: env
	$(COMPOSE) down

build: env
	$(COMPOSE) build

# Fresh checkout: containers up, PHP dependencies, the schema, the reference rows
# and the sample images.
install: up
	$(EXEC) composer install
	$(EXEC) vendor/bin/phinx migrate
	$(EXEC) vendor/bin/phinx seed:run

migrate: env
	$(EXEC) vendor/bin/phinx migrate

seed: env
	$(EXEC) vendor/bin/phinx seed:run

logs: env
	$(COMPOSE) logs -f --tail=100

# The movie workers supervisord runs
# supervisorctl status exits 3 when a program is not RUNNING; prune is meant to have exited.
workers: env
	$(COMPOSE) exec movies supervisorctl status || true

# Each downloader on a short known period: one "ok" line per data server
shell: env
	$(EXEC) bash

exec: env
	$(EXEC) $(cmd)

test: env
	$(PHPUNIT) tests/unit_tests

event-tests: env
	$(PHPUNIT) tests/unit_tests/events/

regression-tests: env
	$(PHPUNIT) tests/unit_tests/regression/

# Run only tests whose method name matches the given regex.
# Usage: make test-filter f=<regex>      (also accepts: filter=, FILTER=)
test-filter: env
	@if [ -z "$(f)$(filter)$(FILTER)" ]; then \
		echo "Error: pass a filter, e.g. make test-filter f=testItShouldFallBack"; exit 1; \
	fi
	$(PHPUNIT) tests/unit_tests --filter '$(f)$(filter)$(FILTER)'

# Run a single test file (or limit to a sub-directory).
# Usage: make test-file p=tests/unit_tests/validation/LegacyEventStringTest.php
test-file: env
	@if [ -z "$(p)$(path)$(PATH_)" ]; then \
		echo "Error: pass a path, e.g. make test-file p=tests/unit_tests/validation/LegacyEventStringTest.php"; exit 1; \
	fi
	$(PHPUNIT) '$(p)$(path)$(PATH_)'

restart-movies: env
	$(COMPOSE) restart movies

db-connect: env
	$(COMPOSE) exec database sh -c 'mysql -u"$$MYSQL_USER" -p"$$MYSQL_PASSWORD" "$$MYSQL_DATABASE"'

# Events-shape migration. Each target is dry-run by default (lists unique
# tree=>shape conversions, no writes); pass APPLY=1 to perform the UPDATEs.
migrate-screenshots: env
	$(MIGRATE_EVENTS)/migrate_screenshots_events_shape.php $(APPLY_FLAG)

migrate-movies: env
	$(MIGRATE_EVENTS)/migrate_movies_events_shape.php $(APPLY_FLAG)

migrate-client-states: env
	$(MIGRATE_EVENTS)/migrate_client_states_events_shape.php $(APPLY_FLAG)

migrate-events: migrate-screenshots migrate-movies migrate-client-states

# Rebuild a movie by its public id (e.g. hl66n). force=true so it re-queues even
# when the cached file already exists. Usage: make requeue-movie id=hl66n
requeue-movie: env
	@if [ -z "$(id)" ]; then echo "Error: pass id=<movieCode>, e.g. make requeue-movie id=hl66n"; exit 1; fi
	$(EXEC) curl -s "http://nginx/?action=reQueueMovie&id=$(id)&force=true"
	@echo
