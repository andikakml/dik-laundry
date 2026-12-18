# Dik-Laundry V2

**Modern Laundry Operations & POS Management System** built with **Laravel 13**, **Blade**, **Tailwind CSS v4**, **Supabase (PostgreSQL)**, and **Vercel**.

Designed for real daily laundry shop operations—combining fast order intake, customizable multi-step laundry workflows, public customer tracking, WhatsApp Click-to-Chat notifications, strict role separation, and accurate cashflow vs. receivables reporting.

---

## Live Demo

- **Production URL:** [https://dik-laundry.vercel.app](https://dik-laundry.vercel.app)

### Demo Accounts

| Role | Email | Password | Scope |
|---|---|---|---|
| **Admin** | `admin@diklaundry.local` | `password123` | Management, analytics, financial reports, services & pricing, staff, settings, void/approvals |
| **Staff** | `staff@diklaundry.local` | `password123` | Daily cashier & production operations, new orders, customer intake, status updates, WhatsApp receipts |

---

## Key Features

### 1. Strict Role Separation (Admin vs. Staff)
- **Admin (Management & Governance):** Executive dashboard, 7-day income chart, payment method breakdown, financial reports & CSV export, service & workflow configuration, staff management, master customer editing, application settings, payment voiding with audit trail, and special unpaid-pickup approvals. Admin is intentionally restricted from performing routine cashier/production tasks.
- **Staff (Cashier & Production Workbench):** Dedicated operational dashboard, 1-click laundry status queue, customer registration, fast order creation, full payment settlement, handover confirmation, WhatsApp notifications, and personal shift payment reconciliation.

### 2. Customer Management
- Unique customer identification by normalized WhatsApp phone number (`08...`, `+628...`, `6208...` → canonical `628...`) to prevent duplicates.
- Fast live search by name or phone number, inline registration during order creation, and complete per-customer order history.

### 3. Dynamic Services & Custom Process Stages
- Configurable laundry services (e.g., *Cuci Kering*, *Cuci Kering Lipat*, *Cuci Kering Setrika*) with per-kg pricing, estimated turnaround hours, active/inactive toggle, and custom ordered status steps.
- **Immutable Order Snapshots:** Every order stores a snapshot of service name, price per kg, and estimated duration so future price updates never alter historical orders.

### 4. Fast Order Intake & Digital WhatsApp Receipts
- Supports fractional weights (e.g., `2.5 kg`) with real-time total calculation, optional clothing item breakdown (*Kemeja*, *Kaos*, *Celana*, *Jaket*, or custom categories), and special care notes.
- Supports immediate full payment (*Cash*, *QRIS*, *Bank Transfer*) or pay-on-pickup within a single database transaction.
- Auto-generated unique receipt numbers (`DIK-YYYYMMDD-XXXX`) and clean WhatsApp Click-to-Chat (`wa.me`) digital receipts with live tracking links.

### 5. Interactive Status Workflow & Public Tracking
- Visual progress stepper and **1-click status advancement** (with custom confirmation modals) from both the order detail page and the active work queue.
- Enforces forward-only stage transitions, records `ready_for_pickup_at` on first arrival, prevents completing unpaid orders without recorded Admin approval, and maintains an append-only status history.
- **Public Customer Tracking (`/tracking/{token}`):** Mobile-friendly, no-login status tracker protected by cryptographically random tokens and rate limiting (`60/min`), displaying progress and full timeline without exposing phone numbers or internal staff data.

### 6. Payment Ledger, Overdue Reminders & Financial Reports
- Dedicated `order_payments` ledger with `lockForUpdate()` transactions, idempotency keys (anti-double-submit), and Admin-only void/correction with mandatory reason & audit trail.
- Automatic detection of orders waiting in *Siap Diambil* for more than 3 days (`Asia/Jakarta` timezone), surfaced on dashboards with 1-click WhatsApp reminder links and a daily scheduled command (`orders:check-overdue-pickups`).
- **Financial Reports (Admin):** Daily, weekly, monthly, and custom date ranges with strict separation between **Cashflow** (based on `paid_at` of valid transactions) and **Order Billing / Receivables**, plus UTF-8 CSV export.

---

## Tech Stack

- **Backend:** PHP 8.5, Laravel 13, Eloquent ORM, Form Requests, Middleware, Service Layer
- **Frontend:** Laravel Blade, Tailwind CSS v4, Vite 8, Vanilla JavaScript, Custom SVG Icons
- **Database:** PostgreSQL (Supabase in production) / MySQL (local development)
- **Deployment:** Vercel (`vercel-php@0.9.0`) + Supabase Session Pooler
- **Testing & Code Quality:** PHPUnit 12 (35 feature & unit tests, 284 assertions), Laravel Pint

---

## Architecture Overview

```text
app/
├── Console/Commands/       # Scheduled overdue pickup reminder command
├── Enums/                  # UserRole, StatusStepKey, PaymentMethod, PaymentStatus, PaymentRecordStatus
├── Http/
│   ├── Controllers/        # Auth, Dashboard, Orders, OrderStatus, Payments, Customers, Services, Reports, Staff, Settings, PublicTracking
│   ├── Middleware/         # EnsureUserHasRole, EnsureUserIsActive
│   └── Requests/           # Server-side FormRequest validators per module
├── Models/                 # 10 Eloquent models with soft deletes, casts, and relationships
└── Services/               # OrderService, OrderStatusService, PaymentService, CustomerService,
                            # OperationalDashboardService, ReportService, WhatsAppService, ActivityLogService
```

### Core Database Tables
`users` · `customers` · `services` · `service_status_steps` · `orders` · `order_items` · `order_status_histories` · `order_payments` · `settings` · `activity_logs`

---

## Local Development Setup

### Prerequisites
- PHP `>= 8.3` (with `pdo_mysql` or `pdo_pgsql`, `mbstring`, `openssl`, `fileinfo`)
- Composer `>= 2.x`
- Node.js `>= 20` & npm
- MySQL or PostgreSQL

### Installation

```bash
# 1. Clone the repository
git clone https://github.com/<your-username>/dik-laundry.git
cd dik-laundry

# 2. Install PHP & frontend dependencies
composer install
npm install

# 3. Configure environment
cp .env.example .env
php artisan key:generate
```

Update `.env` with your local database credentials and timezone:

```env
APP_NAME="Dik-Laundry"
APP_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dik_laundry
DB_USERNAME=root
DB_PASSWORD=
```

Run migrations, seeders, build assets, and start the server:

```bash
# Run migrations and seed default Admin, Staff, Services, and Settings
php artisan migrate --seed

# Optional: Seed realistic 7-day demo operational & financial data
php artisan db:seed --class=DemoDataSeeder

# Build frontend assets
npm run build

# Start local development server
php artisan serve
```

### Running Tests

```bash
php artisan test
# or
vendor/bin/phpunit
```

---

## Deployment (Vercel + Supabase)

This repository includes pre-configured serverless deployment files:
- [`vercel.json`](vercel.json) — `vercel-php@0.9.0` (PHP 8.5), Vite build, static asset routing, `/tmp` cache paths
- [`api/index.php`](api/index.php) — Vercel serverless entrypoint
- [`.vercelignore`](.vercelignore) — Excludes local dev artifacts

### Required Vercel Environment Variables
`APP_NAME`, `APP_KEY`, `APP_URL`, `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`, `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE=postgres`, `DB_USERNAME`, `DB_PASSWORD` (from Supabase **Session Pooler**).

---

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
