# Merchanto — developer task runner.
# Thin wrappers around the Sail/Docker commands documented in the README.
# Run `make` (or `make help`) to list every target.

SAIL := ./vendor/bin/sail
COMPOSER_IMAGE := laravelsail/php84-composer:latest

.DEFAULT_GOAL := help
.PHONY: help env build up down stop restart install key migrate seed fresh \
        assets dev test lint fix stan check user shell logs

help: ## List the available targets
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) \
		| sort \
		| awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

env: ## Create .env from .env.example if it does not exist yet
	@if [ ! -f .env ]; then cp .env.example .env && echo "Created .env from .env.example"; else echo ".env already present"; fi

build: env ## Build the whole app from scratch: deps, containers, key, DB + seed, assets
	docker run --rm -v "$(CURDIR)":/var/www/html -w /var/www/html $(COMPOSER_IMAGE) composer install --ignore-platform-reqs
	$(SAIL) up -d
	$(SAIL) artisan key:generate
	$(SAIL) artisan migrate --seed
	$(SAIL) npm install
	$(SAIL) npm run build
	@echo "Build complete → http://localhost:8080"

up: env ## Start the app (copies .env first if missing)
	$(SAIL) up -d
	@echo "Running → storefront http://localhost:8080/products · admin http://localhost:8080/admin"

down: ## Stop and remove the containers
	$(SAIL) down

stop: ## Stop the containers (without removing them)
	$(SAIL) stop

restart: ## Restart the containers
	$(SAIL) restart

install: ## Install PHP dependencies inside the container
	$(SAIL) composer install

key: ## Generate the application key
	$(SAIL) artisan key:generate

migrate: ## Run database migrations
	$(SAIL) artisan migrate

seed: ## Seed the database with demo data
	$(SAIL) artisan db:seed

fresh: ## Drop, re-migrate and re-seed the database
	$(SAIL) artisan migrate:fresh --seed

assets: ## Install and build the front-end assets
	$(SAIL) npm install
	$(SAIL) npm run build

dev: ## Run the Vite dev server with hot reload
	$(SAIL) npm run dev

test: ## Run the full Pest test suite and print the output
	$(SAIL) artisan test

lint: ## Check code style (Duster)
	$(SAIL) bin duster lint

fix: ## Auto-fix code style (Duster)
	$(SAIL) bin duster fix

stan: ## Run static analysis (Larastan, level 6)
	$(SAIL) bin phpstan analyse

check: lint stan test ## Run every quality gate: style, static analysis, tests

user: ## Create a Filament admin user
	$(SAIL) artisan make:filament-user

shell: ## Open a shell inside the app container
	$(SAIL) shell

logs: ## Follow the container logs
	$(SAIL) logs -f
