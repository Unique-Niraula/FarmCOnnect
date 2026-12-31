<div align="center">

# FarmConnect

**A local agricultural marketplace for Nepal**

Connect farmers and buyers, negotiate produce orders, and manage marketplace trust - in English and Nepalese.

[Quick start](#quick-start) · [Five-minute demo](#five-minute-demo) · [Features](#features) · [Testing](#testing) · [Project structure](#project-structure)

</div>

## Overview

FarmConnect is a server-rendered PHP and MariaDB application for discovering farm products across Nepal. Buyers can search and save listings, ask farmers questions, make offers, and track purchases. Farmers can manage listings and inventory, apply for verification, and respond to purchase requests. Administrators can review applications, moderate users and listings, resolve reports, and reply to support messages.

The project is designed for a supervised local or classroom pilot. It uses no external PHP framework or JavaScript build step; the local launcher starts its own MariaDB and PHP/Apache server.

## Features

### Marketplace

- Search by product name, local name, district, category, unit, and price range
- Browse vegetables, fruits, grains, pulses, spices, dairy, livestock, and other farm products
- View listing details, pickup areas, availability, farm profiles, and reviews
- Save listings and switch between buyer and farmer modes on a farmer account
- Support for Nepali names and Nepali/English product content
- Dated Kalimati wholesale-price comparison in table and chart views

### Buyers

- Register and manage a profile
- Send questions through listing-specific conversations
- Submit purchase requests at the asking price or make a counteroffer
- Track pending, countered, accepted, completed, cancelled, and declined requests
- Contact accepted sellers after a purchase is accepted
- Submit reports and reviews after a completed purchase

### Farmers

- Apply for verification with farm district, locality, products, verification method, and evidence
- Publish, edit, pause, or restore listings
- Set quantity, unit, pickup area, district, asking price, and optional photo
- Describe livestock with species, breed, and age
- Accept, decline, or counter purchase requests
- Mark accepted orders as collected

### Administration and moderation

- Review and approve or return farmer applications
- Manage accounts, listings, categories, and platform announcements
- Hide or restore listings and suspend or restore accounts
- Process listing, account, request, review, and appeal reports
- Answer buyer and farmer customer-support conversations
- Preserve an audit history for moderation actions

### Trust and transaction safety

- CSRF protection and strict server-side form validation
- Password hashing with PHP `password_hash()`
- HTTP-only, SameSite, and HTTPS-aware session cookies
- MariaDB transactions for purchase decisions and stock deductions
- Listing revision checks to reject stale edits
- One-time stock deduction when a purchase is accepted
- CSP and security headers
- Uploaded image validation and name sanitation

## Technology

| Area | Technology |
| --- | --- |
| Application | PHP 8.2+ |
| Database | MariaDB/MySQL |
| Web server | Apache or PHP's built-in development server |
| Front end | Server-rendered HTML, CSS, and vanilla JavaScript |
| Data access | PDO with prepared statements |
| Tests | Python 3 with `requests` and `BeautifulSoup` |

No npm or Composer dependencies are required to run the application.

## Quick start

The recommended local setup runs a private MariaDB instance and an Apache/PHP server from the project directory.

### Requirements

- Linux
- PHP 8.2 or newer with `pdo_mysql`
- MariaDB server and client tools
- Apache 2 with `mod_php`, or the PHP built-in server
- Bash and `flock`
- Python 3 only for the browser-level regression tests

On Debian or Ubuntu:

```bash
sudo apt update
sudo apt install apache2 mariadb-server mariadb-client php php-mysql libapache2-mod-php
```

Check the required PHP module:

```bash
php -m | grep -iE 'pdo|mysql'
```

### Run the demo

From the repository root:

```bash
chmod +x bin/start-local.sh
./bin/start-local.sh
```

The script:

1. Creates an isolated MariaDB data directory in `var/`
2. Starts MariaDB on a local Unix socket
3. Creates the `farmconnect` database and least-privilege app user
4. Applies `database/schema.sql` and any required upgrades
5. Seeds fictional classroom accounts and listings
6. Starts Apache or the PHP built-in server
7. Prints the local URL

Open the URL shown in the terminal. Press `Ctrl+C` to stop the services.

Demo sign-ins are generated locally and stored at:

```text
var/demo-accounts.txt
```

The database, password, sessions, uploads, logs, and generated account file are isolated under `var/`; they are not application source files.

### Reset the demo database

Stop the server, remove only the generated data directory and credentials, then start again:

```bash
rm -rf var/mysql var/mysql.sock var/db-password var/demo-accounts.txt var/livestock-seeded
./bin/start-local.sh
```

Do not run reset commands against a database containing real pilot data.

## Five-minute demo

Use two browser windows or separate browser profiles.

1. Open `var/demo-accounts.txt` and log in to the buyer account in the first window.
2. Search for `golbheda` or `Local Tomatoes`.
3. Open the listing and submit a 3 kg purchase offer at Rs. 55 per kg.
4. Sign in to `farmer@farmconnect.test` in the second window and open **Requests**.
5. Send a counteroffer of Rs. 60 per kg.
6. Return to the buyer window and accept the counteroffer.
7. Verify that the accepted total is Rs. 180 and stock decreases from 80 kg to 77 kg.
8. Open **Messages** or **Customer support** to test direct communication and moderation.
9. Sign in to the admin account to review the application, moderation, or support queues.

## College MySQL + Apache setup

For a supervised classroom or college installation:

1. Create a dedicated database and app account.
2. Set a strong first-administrator email and password.
3. Run the schema and setup script.
4. Start Apache against `public/` and configure `var/` for private runtime state.

Example database setup:

```sql
CREATE DATABASE farmconnect
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER 'farm_app'@'localhost'
  IDENTIFIED BY 'replace-with-a-long-random-password';

GRANT SELECT, INSERT, UPDATE ON farmconnect.*
  TO 'farm_app'@'localhost';

FLUSH PRIVILEGES;
```

Import the schema:

```bash
mariadb -u root farmconnect < database/schema.sql
```

Configure an external database and create the first administrator:

```bash
export FARM_DSN='mysql:host=127.0.0.1;dbname=farmconnect;charset=utf8mb4'
export FARM_USER='farm_app'
export FARM_PASSWORD='replace-with-a-long-random-password'
export FARM_ADMIN_EMAIL='admin@example.edu.np'
export FARM_ADMIN_PASSWORD='use-a-strong-password-at-least-12-characters'

php bin/setup.php
```

The setup script requires credentials of 12-72 bytes for the first administrator. Use a separate environment file or service configuration for production credentials; never commit passwords.

For Apache, serve only `public/` as the document root. Keep `app/`, `database/`, `bin/`, and `var/` outside the web root. The PHP process needs:

- Read/write access to `var/uploads/`
- Read/write access to `var/sessions/`
- Read access to application files
- Network or Unix-socket access to MariaDB

The application sets a restrictive CSP and `X-Content-Type-Options: nosniff`; configure HTTPS at the reverse proxy or Apache layer for a network deployment.

## Configuration

| Variable | Purpose |
| --- | --- |
| `FARM_DSN` | Optional external PDO DSN |
| `FARM_USER` | Optional external database username |
| `FARM_PASSWORD` | Optional external database password |
| `FARM_ADMIN_EMAIL` | First administrator email for non-demo setup |
| `FARM_ADMIN_PASSWORD` | First administrator password for non-demo setup |
| `FARM_PORT` | Local server port; defaults to `8080` |

Without `FARM_DSN`, the local launcher connects through `var/mysql.sock` and `var/db-password`.

## Data model

The application uses separate tables for accounts, verification applications, categories, listings, purchase requests, messages, favorites, reviews, and moderation records.

```mermaid
erDiagram
  USERS ||--o{ FARMER_APPLICATIONS : submits
  USERS ||--o{ PRODUCTS : publishes
  CATEGORIES ||--o{ PRODUCTS : groups
  USERS ||--o{ PURCHASE_REQUESTS : submits
  PRODUCTS ||--o{ PURCHASE_REQUESTS : receives
  USERS ||--o{ MESSAGES : sends
  USERS ||--o{ SAVED_LISTINGS : saves
  PURCHASE_REQUESTS ||--o| LISTING_REVIEWS : receives
  USERS ||--o{ MODERATION_CASES : reports
```

Purchase decisions are serialized by database transaction. Acceptance verifies the current listing quantity and revision, records the agreed price and status, and deducts stock once. Repeated or stale decisions are rejected instead of being applied twice.

## Testing

Install the Python test dependencies:

```bash
python3 -m pip install requests beautifulsoup4
```

Run the regression suites from the repository root:

```bash
python3 tests/stock.py
python3 tests/verification.py
python3 tests/moderation.py
python3 tests/admin_access.py
```

The tests copy the application into temporary directories, start isolated local servers and MariaDB instances, and exercise the UI through HTTP. They cover:

- Concurrent purchase acceptance and stale listing edits
- Counteroffers and one-time stock deductions
- Farmer verification and stale application approvals
- Listing, account, request, review, and appeal moderation
- Admin grant and revoke behavior
- Report privacy and support behavior

Before a pilot, test all flows on a fresh database and keep demo accounts separate from real participant data.

## Project structure

```text
app/        PHP domain logic and database access
bin/        Local server launcher, Apache config, and setup script
database/   Schema, migrations, seed data, and price snapshots
public/     Web document root, assets, routes, and public entry point
tests/      Isolated browser-level Python regression tests
views/      Server-rendered HTML/PHP templates
var/        Generated database, sessions, uploads, passwords, and logs
```

## Pilot workflow

1. Set up a separate database on the classroom or college machine.
2. Ask a farmer to publish a real or representative local listing.
3. Ask a buyer to search by the name normally used in that area.
4. Negotiate quantity and price, then accept the request.
5. Have the administrator respond to a support question or report.
6. Record search terms, hesitation points, stock outcomes, and required fixes.
7. Repeat the affected flow after each change.

## Deployment notes

- Back up the MariaDB database and `var/uploads/` before upgrades.
- Do not expose `var/`, `app/`, `database/`, or `bin/` under the web document root.
- Use HTTPS and strong database credentials for a network deployment.
- Restrict database privileges to the CRUD operations the application needs.
- Keep teacher, farmer, buyer, and demonstration accounts separate.
- Local demo accounts and uploaded listings should not be reused as pilot data.

## License

No license has been added to this repository. Copyright terms and reuse permissions should be clarified by the project owner before external distribution or commercial use.
