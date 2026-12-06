# Docker Compose API
up:
	docker-compose up -d

down:
	docker-compose down

build:
	docker-compose build

# pull fresh base images and rebuild php-fpm without cache (picks up OS/security patches)
rebuild:
	docker-compose build --pull --no-cache php-fpm

# php-fpm container
c ?= list
composer:
	docker-compose exec -u $$(id -u):$$(id -g) php-fpm sh -c "composer ${c}"

.PHONY: artisan
a ?= about
artisan:
	docker-compose exec -u $$(id -u):$$(id -g) php-fpm sh -c "php artisan ${a}"

tinker:
	docker-compose exec -it -u $$(id -u):$$(id -g) php-fpm sh -c "php artisan tinker"

shell:
	docker-compose exec -it -u $$(id -u):$$(id -g) php-fpm sh

dbfresh:
	docker-compose exec php-fpm sh -c "php artisan migrate:fresh --seed && php artisan app:refresh-test-data"

pint:
	./vendor/bin/pint --dirty

clear:
	docker-compose exec php-fpm sh -c "php artisan cache:clear && php artisan config:clear && php artisan route:clear && php artisan view:clear"

## tests
f ?=
test-feature:
	docker-compose exec -it php-fpm sh -c "php artisan test tests/Feature/${f}"

u ?=
test-unit:
	docker-compose exec -it php-fpm sh -c "php artisan test tests/Unit/${u}"

test-all:
	docker-compose exec -it php-fpm sh -c "php artisan test"

# nodejs container
n ?= help
npm:
	docker-compose exec -u $$(id -u):$$(id -g) node sh -c "npm ${n}"

node:
	docker-compose exec -it -u $$(id -u):$$(id -g) node sh

vite:
	docker-compose exec -it -u $$(id -u):$$(id -g) node sh -c "npm run dev"

# redis container
redis:
	docker-compose exec -it redis sh
