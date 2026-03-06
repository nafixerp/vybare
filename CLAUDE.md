# Vybare ERP System

PHP-based Enterprise Resource Planning system built on a MySQL database (migrated from SAP SQL Anywhere).

## Project Overview

This is a full-featured ERP application for managing business operations including accounting, inventory, sales, purchases, client management, and HR. The system was built from an existing database schema containing 88 tables with real business data.

## Tech Stack

- **Backend:** PHP 8+ (no framework, vanilla PHP with PDO)
- **Database:** MySQL 8 / MariaDB (utf8mb4 charset)
- **Frontend:** HTML5, CSS3, vanilla JavaScript
- **Authentication:** Session-based with CSRF protection
- **Architecture:** Module-based (each module is a self-contained directory)

## Directory Structure

```
vybare/
├── index.php                  # Entry point - redirects to dashboard or login
├── .htaccess                  # Apache config (security, rewrites)
├── complete_database_export.sql  # Full DB schema + data (SAP SQL Anywhere → MySQL)
├── CLAUDE.md                  # This file
├── config/
│   ├── app.php               # Application constants (APP_NAME, currency, timezone)
│   └── database.php          # PDO database connection (singleton)
├── includes/
│   ├── functions.php          # Helper functions (auth, formatting, CSRF, pagination)
│   ├── header.php             # HTML header + sidebar navigation
│   └── footer.php             # HTML footer + JS include
├── assets/
│   ├── css/style.css          # Main stylesheet (sidebar, cards, tables, forms, modals)
│   └── js/app.js              # Client-side JS (modals, invoice calculations, filtering)
├── modules/
│   ├── auth/                  # Login/logout
│   │   ├── login.php
│   │   └── logout.php
│   ├── dashboard/
│   │   └── index.php          # KPI cards, recent sales/purchases
│   ├── accounts/              # Accounting module
│   │   ├── index.php          # Account groups overview
│   │   ├── chart.php          # Chart of accounts (CRUD)
│   │   ├── ledger.php         # Account ledger with running balance
│   │   ├── daybook.php        # Daily journal entries
│   │   ├── collection.php     # Payment collections
│   │   └── cdnote.php         # Credit/debit notes
│   ├── inventory/             # Inventory management
│   │   ├── index.php          # Overview + low stock alerts
│   │   ├── items.php          # Items master (CRUD)
│   │   ├── item_detail.php    # Single item view (rates, stock by location)
│   │   ├── stock.php          # Stock view by place/color/size
│   │   ├── transfer.php       # Inter-godown stock transfers
│   │   └── adjustment.php     # Stock adjustments
│   ├── sales/                 # Sales module
│   │   ├── index.php          # Sales overview + KPIs
│   │   ├── invoice.php        # Sales invoices (list + create)
│   │   ├── view.php           # Invoice detail view (printable)
│   │   ├── order.php          # Sales orders
│   │   ├── quotation.php      # Quotations
│   │   └── return.php         # Sales returns
│   ├── purchase/              # Purchase module
│   │   ├── index.php          # Purchase overview
│   │   ├── invoice.php        # Purchase invoices (list + create)
│   │   ├── view.php           # Invoice detail view
│   │   ├── order.php          # Purchase orders
│   │   └── return.php         # Purchase returns
│   ├── clients/               # Client/party management
│   │   ├── index.php          # Client list (CRUD, filter by type/group)
│   │   └── view.php           # Client detail (edit, sales history, collections)
│   ├── hr/                    # Staff / HR
│   │   ├── index.php          # HR overview
│   │   ├── staff.php          # Staff list (CRUD)
│   │   ├── attendance.php     # Daily attendance log
│   │   └── leave.php          # Leave management
│   ├── reports/
│   │   └── index.php          # Reports hub (sales, purchase, stock, trial balance, etc.)
│   └── settings/
│       └── index.php          # App settings, user management, masters, tax setup
└── api/                       # (Reserved for future REST API endpoints)
```

## Database Schema (88 tables)

### Accounting
- `accountg` - Account groups (P&L: Sales, Purchase, Expenses; BS: Assets, Liabilities)
- `accountgbs` - Balance sheet headings
- `accountm` - Chart of accounts (master)
- `daybook` / `daybookpart` - Journal entries (double-entry)
- `daylock` - Date locks for closing periods
- `cdnote` - Credit/debit notes
- `collection` - Payment collections from clients
- `pdcdet` - Post-dated cheques

### Inventory
- `items` - Item master (code, name, company, category, units, tax settings)
- `itemsstk` - Stock by item+place+color+size (opening, current, MRP, cost, barcode)
- `itemrate` - Rates by item+color+size+ratetype
- `itemadj` - Stock adjustments
- `itemunitconv` - Item-specific unit conversions
- `categorymain` / `categorysub` - Item categories
- `company` - Brand/company master with rate percentages
- `color` / `colorgrp` / `colorgrpdet` - Color management
- `sizes` - Size master
- `places` - Godown/warehouse locations
- `units` / `unitconv` - Units of measurement + conversion rates
- `rawmat` - Raw materials
- `transferm` / `transferd` - Inter-godown stock transfers

### Sales
- `salesm` / `salesd` - Sales invoices (header/detail) with GST (SGST/CGST/IGST)
- `sorderm` / `sorderd` - Sales orders
- `quotnm` / `quotnd` / `quotnhd` - Quotations with configurable headers
- `sreturnm` / `sreturnd` - Sales returns
- `orderm` / `orderd` - Custom/job orders
- `despatch` - Despatch modes
- `sman` - Salesmen master (with commission %)

### Purchase
- `purchasem` / `purchased` - Purchase invoices with GST
- `porderm` / `porderd` - Purchase orders
- `preturnm` / `preturnd` - Purchase returns

### Clients/Parties
- `clients` - Client master (customer/supplier, balance, credit limit, GST)
- `clientsgrp` - Client groups
- `clientsroute` - Routes for delivery
- `clientsagng` / `clientsagtable` - Ageing configuration

### Tax
- `vatgrp` - VAT/GST groups
- `vatitemgrp` - Item-wise GST grouping
- `taxtable` - Tax rates with account heads
- `taxperc` - Tax percentage master
- `billtype` - Invoice types

### HR / Staff
- `staff` - Staff master (salary, section, join date)
- `staff_log` - Attendance log (in/out timestamps)
- `staffleave` - Leave records
- `section` - Department sections

### Users
- `userm` - User accounts (code, name, password)
- `userd` - User permissions (menu items)
- `userhist` - Login history

### Configuration
- `generals` / `generald` / `generali` / `generalstr` - Key-value application settings
- `state` - State codes (for GST)
- `ratetype` - Rate type master (retail, wholesale, MRP, etc.)
- `rateformula` - Rate calculation formulas
- `disctable` - Discount tables by rate type

### Miscellaneous
- `appoint` - Appointments/scheduler
- `phonebook` - Contact directory
- `reminder` - Recurring reminders
- `shedule` - Schedule planner
- `site` - Site/location master
- `ruffwrk` - Rough/pending work tracker
- `fashion` - Product image references
- `paintsrate` - Special rates for paints category
- `chqlist` - Cheque tracking
- `delpart` - Deleted particulars log
- `pbcat*` - PowerBuilder catalog tables (legacy)

## Key Conventions

### Code Patterns
- **Master-Detail pattern**: Header tables (`salesm`, `purchasem`, `sorderm`) + detail tables (`salesd`, `purchased`, `sorderd`) linked by `slno`
- **Serial numbers**: Most transactions use `slno` (DECIMAL) as primary key, auto-incremented manually via `MAX(slno) + 1`
- **Document numbers**: `docno` column stores human-readable document numbers (with prefixes)
- **Control field**: `control` column (SMALLINT) is used for internal tracking/status
- **Status field**: `status` = 0 (pending/open), 1 (completed/posted)
- **Date fields**: Always `DATE` type, stored as `tdate`
- **Code columns**: Most codes are `CHAR(10)`, names are `VARCHAR(30-50)`
- **Money**: `DECIMAL(10,2)` or `DECIMAL(14,2)` for amounts
- **Flags**: Single `CHAR(1)` - 'Y'/'N' for boolean, 'D'/'C' for debit/credit, etc.

### PHP Conventions
- Each page includes `header.php` (which starts session, loads config/DB/functions)
- Authentication via `requireLogin()` at top of each protected page
- CSRF protection: `csrfToken()` in forms, `verifyCsrf()` on submission
- Flash messages: `setFlash('type', 'msg')` + `getFlash()` in header
- Pagination: `paginate($db, $query, $params, $page)` returns `['data', 'total', 'pages']`
- All user input sanitized with `sanitize()` (htmlspecialchars)
- Database queries use PDO prepared statements (parameterized)

### GST Support
- Sales and purchase invoices support SGST, CGST, IGST fields
- State codes in `state` table for determining intra/inter-state supply
- VAT groups and item GST groups for tax calculation
- TCS (Tax Collected at Source) percentage and amount fields

### Multi-Dimensional Stock
- Stock is tracked by: item code + place (godown) + color + size
- Each combination has its own MRP, cost, purchase rate, wholesale rate, barcode
- Reorder level tracking per stock variant

## Development Commands

```bash
# Import database
mysql -u root -p vybare_erp < complete_database_export.sql

# Start PHP development server
php -S localhost:8000

# Set database credentials via environment
export DB_HOST=localhost
export DB_NAME=vybare_erp
export DB_USER=root
export DB_PASS=yourpassword
```

## Configuration

Database credentials can be set via environment variables:
- `DB_HOST` (default: localhost)
- `DB_NAME` (default: vybare_erp)
- `DB_USER` (default: root)
- `DB_PASS` (default: empty)
- `BASE_URL` (default: /)
- `APP_ENV` (set to `production` to disable error display)

## Security Notes

- Passwords in `userm` table are stored as plain text (legacy system) - should be hashed with `password_hash()` in production
- Session cookies are HttpOnly with SameSite=Strict
- CSRF tokens protect all POST forms and destructive GET actions
- SQL injection prevented via PDO prepared statements
- XSS prevented via `htmlspecialchars()` output encoding
- `.htaccess` blocks access to `.sql`, `.env`, `.ini`, `.log` files and the `config/` directory
- The `api/` directory is reserved for future REST endpoints
