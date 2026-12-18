<div align="center">

# dik-laundry

### Modern Laundry Operations & POS Management System

[![Live Demo](https://img.shields.io/badge/LIVE%20DEMO-DIK--LAUNDRY.VERCEL.APP-0e2631?style=for-the-badge&logo=vercel&logoColor=white)](https://dik-laundry.vercel.app)
[![Laravel](https://img.shields.io/badge/LARAVEL-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![Tailwind CSS](https://img.shields.io/badge/TAILWIND%20CSS-V4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![Supabase](https://img.shields.io/badge/SUPABASE-POSTGRESQL-3FCF8E?style=for-the-badge&logo=supabase&logoColor=white)](https://supabase.com)
[![Hotwire Turbo](https://img.shields.io/badge/HOTWIRE-TURBO-FFE801?style=for-the-badge&logo=hotwire&logoColor=black)](https://turbo.hotwired.dev)

<br />

**[Experience it live → https://dik-laundry.vercel.app](https://dik-laundry.vercel.app)**

</div>

---

Designed for real daily laundry shop operations—combining fast order intake, customizable multi-step laundry workflows, public customer tracking, WhatsApp Click-to-Chat notifications, strict role separation, and accurate cashflow vs. receivables reporting.

## Demo Accounts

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
- Configurable laundry services (e.g., *Cuci Kering*, *Cuci Kering Lipat*, *Cuci Kering Setrika*) with per-kg pricing, active/inactive toggle, and custom ordered status steps.
- **Immutable Order Snapshots:** Every order stores a snapshot of the service name and price per kg so future price changes never alter historical orders.

### 4. Fast Order Intake & Digital WhatsApp Receipts
- Supports fractional weights (e.g., `2.5 kg`) with real-time total calculation, optional clothing item breakdown (*Kemeja*, *Kaos*, *Celana*, *Jaket*, or custom categories), and special care notes.
- Supports immediate full payment (*Cash*, *QRIS*, *Bank Transfer*) or pay-on-pickup within a single database transaction.
- Auto-generated unique receipt numbers (`DIK-YYYYMMDD-XXXX`) and clean WhatsApp Click-to-Chat (`wa.me`) digital receipts with live tracking links.

### 5. Interactive Status Workflow & Public Tracking
- Visual progress stepper and **1-click status advancement** (with custom confirmation modals) from both the order detail page and the active work queue.
- Enforces forward-only stage transitions, records `ready_for_pickup_at` on first arrival, prevents completing unpaid orders without recorded Admin approval, and maintains an append-only status history.
- **Public Customer Tracking (`/tracking/{token}`):** Mobile-friendly, no-login status tracker protected by cryptographically random tokens and rate limiting, displaying order progress and full status timeline without exposing phone numbers or internal staff data.

### 6. Payment Ledger, Overdue Reminders & Financial Reports
- Dedicated payment ledger with row-level locking, idempotency protection (anti-double-submit), and Admin-only void/correction with mandatory reason & audit trail.
- Automatic detection of orders waiting in *Siap Diambil* for more than 3 days (`Asia/Jakarta` timezone), surfaced on dashboards with 1-click WhatsApp reminder links.
- **Financial Reports (Admin):** Daily, weekly, monthly, and custom date ranges with strict separation between **Cashflow** (actual money received) and **Order Billing / Receivables**, plus UTF-8 CSV export.

---

## Tech Stack

- **Backend:** PHP 8.5, Laravel 13, Eloquent ORM
- **Frontend:** Laravel Blade, Tailwind CSS v4, Hotwire Turbo Drive, Vite 8
- **Database:** PostgreSQL (Supabase)
- **Deployment:** Vercel

---

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
