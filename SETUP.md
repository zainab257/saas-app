# SaaS App — Full Setup Guide

A production-ready multi-tenant SaaS boilerplate built with **Laravel 11** (API backend) and **Vue 3** (SPA frontend), featuring Stripe subscriptions, Spatie permissions, and organization-based resource separation.

---

## Tech Stack

| Layer       | Technology                                      |
|-------------|--------------------------------------------------|
| Backend     | Laravel 11, PHP 8.2+                            |
| Auth        | Laravel Sanctum (token-based)                    |
| Permissions | Spatie Laravel Permission                        |
| Billing     | Laravel Cashier (Stripe)                         |
| Frontend    | Vue 3, Vue Router 4, Pinia                       |
| Styling     | TailwindCSS 3                                    |
| HTTP        | Axios                                            |
| Build       | Vite 5                                           |

---

## Project Structure

```
saas-app/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Api/
│   │   │       ├── Admin/
│   │   │       │   └── AdminDashboardController.php
│   │   │       ├── AuthController.php
│   │   │       ├── DashboardController.php
│   │   │       ├── OrganizationController.php
│   │   │       ├── ProjectController.php
│   │   │       └── SubscriptionController.php
│   │   └── Middleware/
│   │       ├── EnsureOrganizationMember.php
│   │       └── EnsureUserIsAdmin.php
│   ├── Models/
│   │   ├── Organization.php    (Billable via Cashier)
│   │   ├── Project.php
│   │   └── User.php            (HasRoles via Spatie)
│   └── Providers/
│       └── AppServiceProvider.php
├── config/
│   ├── saas.php                (plan config & limits)
│   ├── cors.php
│   └── sanctum.php
├── database/
│   ├── migrations/
│   └── seeders/
│       ├── RoleAndPermissionSeeder.php
│       ├── AdminUserSeeder.php
│       └── DemoDataSeeder.php
├── routes/
│   └── api.php
├── frontend/                   (Vue 3 SPA)
│   ├── src/
│   │   ├── assets/css/app.css
│   │   ├── components/         (reusable UI)
│   │   │   ├── AlertBanner.vue
│   │   │   ├── DataTable.vue
│   │   │   ├── Modal.vue
│   │   │   ├── OrgSwitcher.vue
│   │   │   └── StatsCard.vue
│   │   ├── layouts/
│   │   │   ├── AdminLayout.vue
│   │   │   ├── AppLayout.vue
│   │   │   └── AuthLayout.vue
│   │   ├── lib/
│   │   │   └── axios.js        (API client + interceptors)
│   │   ├── pages/
│   │   │   ├── admin/          (SaaS owner dashboard)
│   │   │   ├── app/            (customer workspace)
│   │   │   └── auth/           (login, register)
│   │   ├── router/index.js
│   │   ├── stores/             (Pinia)
│   │   │   ├── auth.js
│   │   │   ├── billing.js
│   │   │   ├── organization.js
│   │   │   └── project.js
│   │   ├── App.vue
│   │   └── main.js
│   ├── index.html
│   ├── package.json
│   ├── tailwind.config.js
│   └── vite.config.js
└── .env.example
```

---

## Step-by-Step Installation

### Prerequisites

- PHP 8.2+
- Composer 2.x
- Node.js 18+ & npm (or pnpm/yarn)
- MySQL 8 (or MariaDB 10.5+)
- Stripe account (for billing features)

### 1. Clone and Install Backend Dependencies

```bash
cd C:\laragon\www\saas-app

# Install PHP dependencies
composer install
```

### 2. Environment Setup

```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

Edit `.env` with your database credentials and Stripe keys:

```env
DB_DATABASE=saas_app
DB_USERNAME=root
DB_PASSWORD=

STRIPE_KEY=pk_test_YOUR_KEY
STRIPE_SECRET=sk_test_YOUR_KEY
STRIPE_WEBHOOK_SECRET=whsec_YOUR_SECRET
```

### 3. Create Database

```sql
CREATE DATABASE saas_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Or via Laragon's database GUI.

### 4. Run Migrations and Seed

```bash
# Run all migrations
php artisan migrate

# Seed roles, permissions, admin user, and demo data
php artisan db:seed
```

This creates:
- **Roles**: `super-admin`, `org-owner`, `org-admin`, `org-member`
- **Admin user**: `admin@saas-app.test` / `password`
- **Demo customer**: `customer@example.com` / `password`
- **Demo organization** with sample projects

### 5. Install Frontend Dependencies

```bash
cd frontend

# Install npm packages
npm install

# Go back to project root
cd ..
```

### 6. Run the Application

**Terminal 1 — Laravel API:**
```bash
php artisan serve
```
API runs at `http://localhost:8000`

**Terminal 2 — Vue Dev Server:**
```bash
cd frontend
npm run dev
```
Frontend runs at `http://localhost:5173`

Or with Laragon, the API is at `http://saas-app.test` and Vite proxies API calls automatically.

---

## Stripe Configuration

### Create Products & Prices in Stripe Dashboard

1. Go to [Stripe Dashboard > Products](https://dashboard.stripe.com/products)
2. Create three products: **Basic**, **Pro**, **Enterprise**
3. For each, create a monthly and yearly recurring price
4. Copy each Price ID (starts with `price_`) into your `.env`:

```env
STRIPE_PRICE_BASIC_MONTHLY=price_1abc...
STRIPE_PRICE_BASIC_YEARLY=price_2def...
STRIPE_PRICE_PRO_MONTHLY=price_3ghi...
STRIPE_PRICE_PRO_YEARLY=price_4jkl...
STRIPE_PRICE_ENTERPRISE_MONTHLY=price_5mno...
STRIPE_PRICE_ENTERPRISE_YEARLY=price_6pqr...
```

### Webhook Setup (for production)

```bash
# For local testing with Stripe CLI:
stripe listen --forward-to http://saas-app.test/stripe/webhook
```

---

## API Endpoints Reference

### Public
| Method | Endpoint          | Description       |
|--------|-------------------|-------------------|
| POST   | `/api/register`   | Register user     |
| POST   | `/api/login`      | Login             |
| GET    | `/api/plans`      | List plans        |

### Authenticated
| Method | Endpoint                                      | Description            |
|--------|-----------------------------------------------|------------------------|
| GET    | `/api/user`                                   | Current user profile   |
| POST   | `/api/logout`                                 | Logout                 |
| GET    | `/api/organizations`                          | List user's orgs       |
| POST   | `/api/organizations`                          | Create org             |
| GET    | `/api/organizations/{id}/dashboard`           | Dashboard stats        |
| GET    | `/api/organizations/{id}/members`             | List members           |
| POST   | `/api/organizations/{id}/members`             | Invite member          |
| DELETE | `/api/organizations/{id}/members/{user}`      | Remove member          |
| CRUD   | `/api/organizations/{id}/projects`            | Projects CRUD          |
| GET    | `/api/organizations/{id}/billing/status`      | Subscription status    |
| POST   | `/api/organizations/{id}/billing/subscribe`   | Start subscription     |
| POST   | `/api/organizations/{id}/billing/swap`        | Change plan            |
| POST   | `/api/organizations/{id}/billing/cancel`      | Cancel subscription    |
| POST   | `/api/organizations/{id}/billing/resume`      | Resume subscription    |
| GET    | `/api/organizations/{id}/billing/portal`      | Stripe billing portal  |

### Admin (SaaS Owner)
| Method | Endpoint                    | Description           |
|--------|-----------------------------|-----------------------|
| GET    | `/api/admin/stats`          | Platform stats        |
| GET    | `/api/admin/users`          | List all users        |
| GET    | `/api/admin/organizations`  | List all orgs         |
| GET    | `/api/admin/revenue`        | Revenue breakdown     |

---

## Demo Credentials

All passwords are: `password`

| Role           | Email                     | Organization    |
|----------------|---------------------------|-----------------|
| Super Admin    | admin@saas-app.test       | SaaS Admin HQ   |
| Org Owner      | customer@example.com      | Demo Workspace   |
| Org Admin      | alice@example.com         | Demo Workspace   |
| Org Member     | bob@example.com           | Demo Workspace   |
| Org Member     | carol@example.com         | Demo Workspace   |
| Org Member     | david@example.com         | Demo Workspace   |
| Org Owner      | john@acme.com             | Acme Corp        |
| Org Admin      | sarah@acme.com            | Acme Corp        |
| Org Member     | mike@acme.com             | Acme Corp        |
| Org Owner      | emma@starter.io           | Starter Co       |

---

## Git & GitHub Setup

### Initialize Git

```bash
cd C:\laragon\www\saas-app

git init
git add .
git commit -m "Initial commit: SaaS boilerplate with Laravel + Vue 3

- Multi-tenant organization system
- Sanctum token authentication
- Spatie role/permission management
- Stripe subscription billing via Cashier
- Vue 3 SPA with Pinia, Vue Router, TailwindCSS
- Admin dashboard and customer workspace
- REST API with organization-scoped resources"
```

### Push to GitHub

```bash
# 1. Create a new repository on GitHub (do NOT initialize with README)
#    Go to: https://github.com/new
#    Repository name: saas-app
#    Visibility: Public
#    Do NOT add README, .gitignore, or license

# 2. Add remote and push
git remote add origin https://github.com/YOUR_USERNAME/saas-app.git
git branch -M main
git push -u origin main
```

Replace `YOUR_USERNAME` with your GitHub username.

---

## Production Build

```bash
# Build Vue frontend for production
cd frontend
npm run build

# Optimize Laravel
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

---

## Key Architectural Decisions

1. **Organization as Billable**: Stripe billing is attached to the Organization model (not User), so subscriptions are workspace-level.

2. **Dual Dashboard**: Admin panel at `/admin` for the SaaS owner; customer workspace at `/app` for end users.

3. **Token Auth**: Sanctum tokens allow the Vue SPA to authenticate without cookies/CSRF, ideal for separate frontend deployments.

4. **Org-scoped Resources**: All resources (projects, members) are scoped under `/organizations/{id}/...` to enforce multi-tenant isolation.

5. **Role Hierarchy**: `super-admin` > `org-owner` > `org-admin` > `org-member`, with permissions managed by Spatie.
