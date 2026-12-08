# Kridi

A phone-first credit ledger for neighborhood shops (hanouts) in Morocco.

Many small shops still write customer credit ("kridi") in paper notebooks. Debts get forgotten, disputed or lost, and the owner can't quickly see who owes what. Kridi lets a shop owner record credit and payments, see each balance instantly, send a WhatsApp reminder and print a statement.

**Live demo:** https://kridi.alwaysdata.net
Demo login: `demo@kridi.test` / `password` (fake data only)

> Status: working MVP, built as a portfolio project. It has not been tested with real shops yet.

![Kridi screens](docs/screenshot.webp)

## Features

- One account per shop (register, login, password reset), French and Arabic (RTL)
- Customers: add, edit, search by name or phone, notes
- Transactions: credit and payment, quick amounts, edit and soft delete
- Balances computed in SQL, customer list sorted by who owes the most
- Dashboard: total owed, how many customers owe, payments received today, recent activity
- WhatsApp reminder with a prefilled message in the shop's language
- Customer statement on screen and as a PDF (Arabic supported)
- Dark and light theme, mobile-first, custom error pages

## Stack

Laravel 13, PHP 8.4, Fortify (own Blade views), Blade + Tailwind CSS v4, a little vanilla JS, MySQL / MariaDB, mPDF, PHPUnit.

## Security choices

- Every query is scoped to the logged-in shop (a global scope on each model) and checked again by Policies
- Validation in Form Requests, CSRF on, login rate limiting
- Money stored as `decimal(12,2)`, never float; soft deletes on customers and transactions
- No real customer data in the repo: seeders and factories use fake data only, `.env` is git-ignored

## Run it locally (Windows PowerShell)

Needs PHP 8.3+, Composer, Node 20+ and MySQL.

```powershell
git clone https://github.com/echadaniYassine/kridi.git
cd kridi
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
# set DB_DATABASE, DB_USERNAME, DB_PASSWORD in .env, create the database
php artisan migrate --seed
npm run build
php artisan serve
```

Open http://127.0.0.1:8000 and log in with the demo account above.

## Tests

```powershell
php artisan test
```

Feature tests cover shop scoping (one shop can never see another's data), transactions, balances, reminders, statements, auth, locale and settings.

## Author

Yassine Echadani · https://yassine-echadani.vercel.app/
