# Architecture

GapPilot uses a Next.js frontend and Laravel REST API.

## Frontend
Next.js 16 and TypeScript provide the public website and planned customer and administration interfaces.

## Backend
Laravel 13 owns business logic, authentication, authorisation, organisation isolation, entitlements and analysis orchestration.

## API
Versioned routes use `/api/v1`.

Currently implemented:
- `GET /api/v1/health`

## Database
MariaDB is the reference production database.

MySQL, PostgreSQL and SQLite compatibility requires testing.

## Background processing
Laravel queues will support crawling, extraction, analysis, reporting and notifications.

## Deployment
The reference deployment uses Nginx, PHP-FPM and a private Next.js service.

GapPilot must remain independent of hosting control panels.
