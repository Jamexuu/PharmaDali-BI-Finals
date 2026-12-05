# PharmaDali BI

A pharmacy Point of Sale (POS) and Batch Inventory Management system built with **Laravel 12**, **Inertia.js v2**, **Vue 3**, **TypeScript**, and **Tailwind CSS**.

## Features

- **Admin ID Authentication**: Login using the `ADM-****-*` format with client & server validation, rate limiting, and login confirmation modal.
- **Point of Sale (POS)**: Paginated medicine catalog, category filtering, live search, Regular & Senior/PWD (20% VAT-exempt) computation, Cash/GCash/Card checkout, printable receipts, success modal, and automatic **FEFO** (First-Expired, First-Out) stock deduction.
- **Batch Inventory Management**: Full medicine CRUD, expandable per-medicine batch tracking with distinct expiry dates, Stock In/Out adjustments (new batch, existing batch, or FEFO), expiry status indicators, pagination, and update confirmation modals.
- **Clean Layered Backend**: Separated into `Enums`, `Traits`, pure `Models`, `FormRequests`, `Services`, and thin `Controllers`.

## Tech Stack

- **Backend**: PHP 8.2+, Laravel 12, MySQL, Ziggy
- **Frontend**: Vue 3, TypeScript, Inertia.js v2, Tailwind CSS, Lucide Icons, Vite
- **Testing & Tooling**: PHPUnit 11, ESLint, Prettier, `vue-tsc`

## Quick Start

1. **Install dependencies**
   ```bash
   composer install
   npm install
   ```

2. **Configure environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update the `DB_*` credentials in `.env` and create the `pharmadali_bi` database in MySQL.

3. **Run migrations & seeders**
   ```bash
   php artisan migrate --seed
   ```

4. **Start the app**
   ```bash
   # Windows one-click dev launcher
   run.bat

   # Or via Composer / npm
   composer run dev
   ```

5. **Open in browser**: [http://127.0.0.1:8000](http://127.0.0.1:8000)

### Seeded Admin Accounts

| Role | Admin ID | Password |
| :--- | :--- | :--- |
| PharmaDali Admin | `ADM-0001-A` | `admin123` |
| Maria Santos (Pharmacist) | `ADM-0002-B` | `pharma123` |

## Common Commands

```bash
# Run automated backend tests
php artisan test

# Frontend TypeScript check, lint, and production build
npx vue-tsc --noEmit
npm run lint
npm run build
```

## Documentation

- [Project Setup Guide](docs/setup.md) — Full installation, database configuration, seeding, and troubleshooting guide.
- [Architecture Overview](docs/architecture.md) — Backend layering, domain flows (Admin ID auth & FEFO batching), routes, and frontend layout.
