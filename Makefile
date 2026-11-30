.PHONY: build up down restart status shell migrate fresh test npm-install npm-build logs build-hostinger

build:
	@bash scripts/podman.sh build

up:
	@bash scripts/podman.sh up

down:
	@bash scripts/podman.sh down

restart:
	@bash scripts/podman.sh restart

status:
	@bash scripts/podman.sh status

shell:
	@podman exec -it sah_mikonku_app bash

artisan:
	@bash scripts/podman.sh artisan $(cmd)

composer:
	@bash scripts/podman.sh composer $(cmd)

migrate:
	@bash scripts/podman.sh artisan migrate

fresh:
	@bash scripts/podman.sh artisan migrate:fresh --seed

test:
	@bash scripts/podman.sh test

npm-install:
	@bash scripts/podman.sh npm install

npm-build:
	@bash scripts/podman.sh npm run build

logs:
	@bash scripts/podman.sh logs $(svc)

build-hostinger:
	@bash scripts/build-hostinger.sh
