DC := docker compose run --rm php

.PHONY: help install test phpstan cs-fix cs-check check shell

help:
	@echo "Available targets:"
	@echo "  make install   - composer install"
	@echo "  make test      - run PHPUnit"
	@echo "  make phpstan   - run PHPStan"
	@echo "  make cs-fix    - run PHP-CS-Fixer (apply)"
	@echo "  make cs-check  - run PHP-CS-Fixer (dry-run)"
	@echo "  make check     - run test + phpstan + cs-check"
	@echo "  make shell     - interactive shell in container"

install:
	$(DC) composer install

test:
	$(DC) vendor/bin/phpunit

phpstan:
	$(DC) vendor/bin/phpstan analyse -c phpstan.dist.neon

cs-fix:
	$(DC) vendor/bin/php-cs-fixer fix

cs-check:
	$(DC) vendor/bin/php-cs-fixer fix --dry-run --diff

check: test phpstan cs-check

shell:
	$(DC) bash
