# Boarding House / Apartment Management System (PHP + MySQL)

A dark-themed, full-stack management system with completely separate Admin and Tenant interfaces. One login form auto-detects the account's role and routes accordingly — there is no self-signup; tenant accounts are created only by an Admin and shared with the tenant directly.

## Stack

- **Backend:** PHP (PDO for MySQL)
- **Database:** MySQL
- **Frontend:** Plain HTML/CSS/JavaScript — dark theme, no framework or build step
- JavaScript is used for: the notification bell dropdown, all modals, delete confirmations, and an AJAX-powered "Mark Paid" action on Billing that updates the row instantly and triggers the next billing cycle without a page reload.

## Project Structure

```
boarding-house-php/
├── config/db.php              # Edit your DB credentials here
├── database/schema.sql        # Run this once to create all tables
├── includes/
│   ├── session.php            # Session handling, role guards, audit logging
│   └── functions.php          # Formatting helpers, notification queries
├── auth/
│   ├── login.php              # Single form — routes by role automatically
│   └── logout.php
├── admin/                     # Everything the Admin interface uses
├── tenant/                    # Everything the Tenant interface uses
├── api/
│   └── mark_bill_paid.php     # AJAX endpoint: pay bill + auto-generate next cycle
├── assets/css/style.css       # Dark theme design system
├── assets/js/app.js           # Bell dropdown, modals, AJAX billing
└── index.php                  # Routes to the right interface based on session
```

## Setup

**1. Create the database and import the schema:**
```bash
mysql -u your_user -p -e "CREATE DATABASE boarding_house"
mysql -u your_user -p boarding_house < database/schema.sql
```

**2. Configure your database connection** — open `config/db.php` and fill in your actual MySQL host, database name, username, and password:
```php
define('DB_HOST', 'YOUR_DB_HOST');
define('DB_NAME', 'boarding_house');
define('DB_USER', 'YOUR_DB_USER');
define('DB_PASS', 'YOUR_DB_PASSWORD');
```

**3. Point your web server's document root at the `boarding-house-php` folder** and serve it through PHP (this works the same whether you're using Apache, nginx + PHP-FPM, or any other PHP-capable server — the app itself doesn't assume any particular host or port).

**4. Open the site in your browser and sign in.**

## First login

On the very first page load that touches the database, the app automatically seeds one default Admin account (since the `users` table starts empty):

```
Email:    admin@boardinghouse.local
Password: Admin123!
```

**Change this password immediately** via a "Reset Password" action on the User Accounts page, or create a new admin and delete this seeded one.

## How role-based routing works

- There is **one login form** (`auth/login.php`) used by everyone.
- On successful login, the app reads the account's `role` column (`admin` or `tenant`) from the database and redirects accordingly — `admin/dashboard.php` or `tenant/dashboard.php`.
- Every page in `admin/` calls `require_role('admin')` and every page in `tenant/` calls `require_role('tenant')` — so even if someone guesses a URL, they're bounced back to login unless their account's actual role matches.
- **Tenants cannot create their own accounts.** Only an Admin can create a tenant login (User Accounts page), which they then share with the tenant directly — matching a verbal/in-person handoff rather than email-based signup.

## Feature-to-page map

| Feature | Location |
|---|---|
| Dashboard (room counts) | `admin/dashboard.php` |
| Properties & Rooms | `admin/properties.php` |
| Tenants | `admin/tenants.php` |
| Leases (+ 30-day expiration alerts) | `admin/leases.php` |
| Billing (water/electric/wifi, auto-refreshing cycle) | `admin/billing.php` |
| Maintenance Announcements (admin posts → all tenants see) | `admin/maintenance.php` + `tenant/announcements.php` |
| Visitor Logs | `admin/visitors.php` |
| Reports (tenant-submitted issues) | `admin/reports.php` |
| User Accounts | `admin/users.php` |
| Audit Logs | `admin/audit_logs.php` |
| Tenant Dashboard (name, room, due date, bills) | `tenant/dashboard.php` |
| Tenant → Report an Issue | `tenant/report.php` |

## The automatic 30-day billing cycle

When an Admin clicks **"Mark Paid"** on a bill:
1. `api/mark_bill_paid.php` sets that bill's status to `paid`.
2. It immediately creates the **next** bill for that same tenant, with the same rent/water/electric/wifi amounts, due exactly **30 days** after the previous due date.
3. The billing table updates instantly via JavaScript — no page reload.

This means once a tenant's recurring charges are set up, billing continues generating itself every cycle as long as payments keep getting marked.

## Notifications

Both **lease expirations within 30 days** and **bills due within 7 days** appear automatically in the notification bell (top-right, every admin page) and on the Dashboard — computed live from the database each time the page loads, so there's nothing to keep in sync manually.
