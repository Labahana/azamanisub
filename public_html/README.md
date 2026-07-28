# VTU Platform

Core PHP VTU / fintech platform (no framework).

## XAMPP Setup (Windows)

### Sync after updates (use this every time)

After any code change, run from the project root:

```bat
xampp-update.bat
```

This starts Apache/MySQL and updates Composer packages. **It does not reset your database.**

Your files sync automatically because `C:\xampp\htdocs\vtu` is linked to `public_html/`.

### Quick start (first time only)

1. Install [XAMPP](https://www.apachefriends.org/) to `C:\xampp`
2. Double-click **`xampp-setup.bat`** in the project root folder
3. Open XAMPP Control Panel — ensure **Apache** and **MySQL** are running (green)
4. Visit **http://localhost/vtu/**

### Manual setup

```bat
:: Link project to XAMPP htdocs
mklink /J C:\xampp\htdocs\vtu C:\path\to\new_vtu\public_html

:: Start services (or use XAMPP Control Panel)
C:\xampp\apache_start.bat
C:\xampp\mysql_start.bat

:: Import database
C:\xampp\mysql\bin\mysql.exe -u root < docs\schema.sql

:: Install dependencies
set PATH=C:\xampp\php;%PATH%
composer install
```

### XAMPP URLs

| Page | URL |
|------|-----|
| Homepage | http://localhost/vtu/ |
| User login | http://localhost/vtu/auth/login.php |
| Admin panel | http://localhost/vtu/admin/ |
| API docs | http://localhost/vtu/docs/api.php |

### Default admin

| Field | Value |
|-------|-------|
| Email | `admin@vtuplatform.test` |
| Password | `Admin@12345` |

### XAMPP configuration (`config/config.php`)

| Setting | XAMPP value |
|---------|-------------|
| `BASE_URL` | `http://localhost/vtu` |
| `DB_HOST` | `127.0.0.1` |
| `DB_NAME` | `vtu_platform` |
| `DB_USER` | `root` |
| `DB_PASS` | *(empty)* |

Writable folders: `storage/`, `uploads/`

## Cron (CLI via XAMPP PHP)

```bat
C:\xampp\php\php.exe cron\pin_unlock.php
C:\xampp\php\php.exe cron\transaction_reconciler.php
C:\xampp\php\php.exe cron\provision_virtual_accounts.php
C:\xampp\php\php.exe cron\cleanup_logs.php
C:\xampp\php\php.exe cron\backup.php
```

## API

`POST /api/v1/login.php` with JSON `{ "email", "password" }`  
Use `Authorization: Bearer <token>` on protected routes.

Full docs: http://localhost/vtu/docs/api.php

## Features

- User: auth, wallet, airtime, data, cable, electricity, exam, referrals, API keys, profile, transaction PIN
- Admin: dashboard, users, transactions, plans, providers, settings, activity log
- Integrations: Paystack, Monnify, VTpass, Alpha/Kirani/Smile providers
- Webhooks: paystack, monnify, payvessel, paymentpoint
