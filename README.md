# Lume

Lume is a personal finance tracker built with Laravel. It combines day-to-day money tracking with goals, projections, crypto holdings, exports, and JWT-powered API authentication.

## What It Does

- Tracks income, expenses, and transfers
- Manages savings goals and contributions
- Provides dashboard insights and historical net-flow views
- Supports projection and ROI calculations
- Tracks crypto holdings
- Exports transactions, goals, and summary data
- Offers web session auth and JWT API auth

## Tech Stack

- Backend: PHP 8.2, Laravel 12
- Frontend: Blade, Alpine.js, Tailwind CSS, Vite
- Database: SQLite by default (can be switched via Laravel DB config)
- Auth: Laravel session auth (web) and JWT auth (API)
- Testing: PHPUnit + Laravel test runner
- Tooling: Laravel Pint, PostCSS, Autoprefixer

## Quick Start

### Requirements

- PHP 8.2+
- Composer
- Node.js 18+ and npm

### Installation

```bash
composer install
# macOS/Linux
cp .env.example .env

# Windows (PowerShell)
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
npm install
```

### Run in Development

Run backend and frontend separately:

```bash
php artisan serve
npm run dev
```

Or use the Composer dev script (runs server, queue worker, logs, and Vite together):

```bash
composer run dev
```

## Authentication

### Web Auth

- Login and registration routes are available via web pages.
- Authenticated users can access dashboard, transactions, goals, projections, settings, and tools.

### API Auth

Base API auth routes:

- POST /api/auth/register
- POST /api/auth/login
- POST /api/auth/logout (protected)
- POST /api/auth/refresh (protected)
- GET /api/auth/me (protected)
- GET /api/auth/check-session (protected)

JWT details and examples are documented in docs/authentication.md.

## Useful Commands

```bash
# run test suite
php artisan test

# run a specific test file
php artisan test tests/Feature/AuthenticationTest.php

# format code
./vendor/bin/pint

# build frontend assets
npm run build
```

## Project Areas

- Dashboard and analytics
- Ledger and transaction management
- Goal planning and contributions
- Projection and growth modeling
- Crypto holdings
- Notifications and profile/settings

## Security Notes

- Never commit .env or any file containing real secrets.
- Use .env.example for safe defaults and placeholders.
- Rotate keys immediately if secrets are exposed.

## License

This project is open-sourced under the MIT license.
