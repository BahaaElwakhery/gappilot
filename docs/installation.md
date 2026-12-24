# GapPilot Installation

## Requirements

- PHP 8.3+
- Composer 2
- Node.js 22+
- npm
- A configured database server

MariaDB is the reference database.

## Obtain the source

Once the repository is published:

    git clone https://github.com/BahaaElwakhery/gappilot.git
    cd gappilot

## Recommended installation

From the repository root:

    bash scripts/doctor.sh
    bash scripts/install.sh

The installer checks runtime requirements, installs locked
Composer and npm dependencies, creates backend/.env with
restricted permissions, and generates a Laravel application key.

It does not create databases, run migrations, configure web
servers or start background services.

If installation fails during dependency installation, partially
installed dependencies may remain. Correct the reported problem
and rerun the installer.

If application-key generation fails, the installer removes the
newly created .env file.

The installer refuses to overwrite an existing .env.

## Manual installation

Alternatively, from the repository root:

    composer install --working-dir=backend
    npm ci --prefix frontend
    cd backend
    cp .env.example .env
    chmod 600 .env
    php artisan key:generate

Configure your database in `.env`.

For MariaDB:

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=gappilot
    DB_USERNAME=gappilot

Set your database password locally. Never commit `.env`.

## Initialise database

After creating the database and granting permissions:

    php artisan migrate

Do not run migrations against an existing production database without reviewing them.

## Start backend

From `backend/`:

    php artisan serve --host=127.0.0.1 --port=8000

## Start frontend

From the repository root in another terminal:

    npm run dev --prefix frontend

The frontend normally starts on port 3000.

## Verify API

    curl http://127.0.0.1:8000/api/v1/health

Expected response:

    {"status":"ok","application":"GapPilot","service":"api"}

## Important

These commands provide a local development environment.

They do not configure a reverse proxy, SSL, background workers or production process management.

Do not expose development servers directly to the internet.
