# SaaS App — Multi-Tenant SaaS Boilerplate

A production-ready multi-tenant SaaS application built with **Laravel 11** and **Vue 3**, featuring organization-based workspaces, role management, Stripe billing, and dual dashboards for SaaS owners and customers.

## Features

- **Multi-Tenant Organizations** — Users can create and switch between workspaces, each with isolated data
- **Authentication** — Token-based auth via Laravel Sanctum with login, register, and logout
- **Role & Permission Management** — Spatie Permission with 4-tier hierarchy: Super Admin > Org Owner > Org Admin > Org Member
- **Stripe Subscription Billing** — Laravel Cashier integration with Basic/Pro/Enterprise plans, checkout, plan swapping, cancellation, and Stripe billing portal
- **Admin Dashboard** — Full SaaS owner panel with user management, organization management, project overview, subscription tracking, activity log, and platform settings
- **Customer Dashboard** — Workspace dashboard with project CRUD, team member management, billing, and organization settings
- **REST API** — Clean, organization-scoped API structure for complete frontend-backend separation
- **Vue 3 SPA** — Modern frontend with Vue Router, Pinia state management, Axios HTTP client, and TailwindCSS

## Tech Stack

| Layer       | Technology                          |
|-------------|-------------------------------------|
| Backend     | Laravel 11, PHP 8.2+               |
| Auth        | Laravel Sanctum                     |
| Permissions | Spatie Laravel Permission           |
| Billing     | Laravel Cashier (Stripe)            |
| Frontend    | Vue 3, Vue Router 4, Pinia         |
| Styling     | TailwindCSS 3                       |
| HTTP Client | Axios                               |
| Build Tool  | Vite 5                              |

## Quick Start

### Prerequisites

- PHP 8.2+, Composer 2.x
- Node.js 18+, npm
- MySQL 8+ or MariaDB 10.5+

### Installation

```bash
# Install PHP dependencies
composer install

# Environment setup
cp .env.example .env
php artisan key:generate

# Configure .env with your database credentials

# Create database and run migrations + seeders
php artisan migrate
php artisan db:seed

# Install frontend dependencies
cd frontend && npm install && cd ..
```

### Running the App

```bash
# Terminal 1 — Laravel API
php artisan serve

# Terminal 2 — Vue frontend
cd frontend && npm run dev
```

Open **http://localhost:5173** in your browser.

### Demo Accounts

All passwords are: `password`

| Role        | Email                  | Organization     |
|-------------|------------------------|------------------|
| Super Admin | admin@saas-app.test    | SaaS Admin HQ   |
| Org Owner   | customer@example.com   | Demo Workspace   |
| Org Admin   | alice@example.com      | Demo Workspace   |
| Org Member  | bob@example.com        | Demo Workspace   |
| Org Owner   | john@acme.com          | Acme Corp        |
| Org Owner   | emma@starter.io        | Starter Co       |

## Project Structure

```
├── app/
│   ├── Http/Controllers/Api/       # REST API controllers
│   │   ├── Admin/                  # Admin-only endpoints
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── OrganizationController.php
│   │   ├── ProjectController.php
│   │   └── SubscriptionController.php
│   ├── Http/Middleware/            # Auth & org membership guards
│   └── Models/                    # User, Organization, Project
├── config/saas.php                # Plan pricing & limits config
├── database/
│   ├── migrations/
│   └── seeders/                   # Roles, admin, demo data
├── routes/api.php                 # All API routes
└── frontend/
    └── src/
        ├── components/            # Reusable UI (DataTable, Modal, StatsCard, etc.)
        ├── layouts/               # Auth, App, Admin layouts
        ├── pages/                 # All page components
        │   ├── admin/             # Admin panel (7 pages)
        │   ├── app/               # Customer workspace (5 pages)
        │   └── auth/              # Login, Register
        ├── stores/                # Pinia stores (auth, org, project, billing)
        ├── lib/axios.js           # API client with token interceptor
        └── router/index.js        # Routes with auth guards
```

## API Overview

### Public
| Method | Endpoint         | Description    |
|--------|------------------|----------------|
| POST   | `/api/register`  | Register user  |
| POST   | `/api/login`     | Login          |
| GET    | `/api/plans`     | List plans     |

### Authenticated (Organization-Scoped)
| Method | Endpoint                                    | Description          |
|--------|---------------------------------------------|----------------------|
| GET    | `/api/organizations`                        | List user's orgs     |
| POST   | `/api/organizations`                        | Create org           |
| GET    | `/api/organizations/{id}/dashboard`         | Dashboard stats      |
| CRUD   | `/api/organizations/{id}/projects`          | Project management   |
| GET    | `/api/organizations/{id}/members`           | List members         |
| POST   | `/api/organizations/{id}/members`           | Invite member        |
| GET    | `/api/organizations/{id}/billing/status`    | Subscription status  |
| POST   | `/api/organizations/{id}/billing/subscribe` | Start subscription   |

### Admin
| Method | Endpoint                          | Description         |
|--------|-----------------------------------|---------------------|
| GET    | `/api/admin/stats`                | Platform stats      |
| CRUD   | `/api/admin/users`                | User management     |
| CRUD   | `/api/admin/organizations`        | Org management      |
| CRUD   | `/api/admin/projects`             | Project management  |
| GET    | `/api/admin/subscriptions`        | All subscriptions   |
| GET    | `/api/admin/activity`             | Activity log        |
| GET    | `/api/admin/settings`             | Platform settings   |

## Stripe Setup

1. Create products (Basic, Pro, Enterprise) in [Stripe Dashboard](https://dashboard.stripe.com/products)
2. Add monthly + yearly prices for each
3. Copy Price IDs to your `.env`:

```env
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
STRIPE_PRICE_BASIC_MONTHLY=price_...
STRIPE_PRICE_PRO_MONTHLY=price_...
STRIPE_PRICE_ENTERPRISE_MONTHLY=price_...
```

## Production Build

```bash
cd frontend && npm run build && cd ..
php artisan config:cache
php artisan route:cache
php artisan optimize
```

## Architecture Decisions

- **Organization-level billing** — Subscriptions attach to the Organization model, not User
- **Token auth** — Sanctum bearer tokens for clean SPA-API separation
- **Org-scoped resources** — All data routes nested under `/organizations/{id}/` for tenant isolation
- **Dual dashboards** — `/admin` for SaaS owner, `/app` for customer workspaces
- **Role hierarchy** — `super-admin` > `org-owner` > `org-admin` > `org-member`

## License

MIT
