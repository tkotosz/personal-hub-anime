# anime's tasks. They need only Docker.
export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)
TEST := docker compose -f compose.test.yaml
RUN := $(TEST) run --rm --no-TTY anime-test sh -c

.PHONY: test lint check

test: ## Behat and PHPUnit
	$(TEST) build -q anime-test
	$(RUN) 'composer install -q --no-progress && vendor/bin/behat --strict --no-interaction && vendor/bin/phpunit'

lint: ## PHPStan and PHPCS
	$(TEST) build -q anime-test
	$(RUN) 'composer install -q --no-progress && vendor/bin/phpstan analyse --no-progress --memory-limit=1G && vendor/bin/phpcs'

check: test lint
