.PHONY: up down build migrate seed test logs shell

up:
	docker compose up -d

down:
	docker compose down

build:
	docker compose build

migrate:
	docker compose exec app php artisan migrate

seed:
	docker compose exec app php artisan db:seed

test:
	docker compose exec app php artisan test

logs:
	docker compose logs -f app queue frontend

shell:
	docker compose exec app sh
