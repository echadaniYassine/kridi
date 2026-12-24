# Kridi

A phone-first credit ledger for neighborhood shops (hanouts) in Morocco.

Many small shops still write customer credit ("kridi") in paper notebooks. Debts get forgotten, disputed or lost, and the owner can't quickly see who owes what. Kridi lets a shop owner record credit and payments, see each balance instantly, send a WhatsApp reminder and print a statement.

**Live demo:** https://kridi.alwaysdata.net
Demo login: `demo@kridi.test` / `password` (owner). Assistants: `caissier@kridi.test` and `caissiere@kridi.test`, same password. Fake data only.

> Status: working MVP, built as a portfolio project. It has not been tested with real shops yet.

![Kridi screens](docs/screenshot.webp)

## Features

- One account per shop, with the shop type chosen at signup (épicerie, pharmacie, aluminium…), French and Arabic (RTL)
- Clients: first name, last name, phone, address, note; search by name or phone
- Monthly kridi: credit of a month is due on the 5th of the next month. After that the client is late and appears in Relances; if a month is still unpaid when the next one is due, the client is blocked (payments only) until the owner unlocks them for the rest of the month
- No advance: a payment can never be more than what the client owes
- Monthly receipt PDF made automatically when a month is fully paid, with the due date, the payment date and the days late
- PDFs in the app language, with a button for the other language
- Team: owner and cashiers with permissions, activity log, per-member report
- Works without internet (installable web app): home, clients, history, new client, credit and payment, with the same menu; everything is sent automatically when the connection returns
- Subscription paid in cash: 30-day trial, then the admin sets the "paid until" date; an unpaid or stopped shop is locked, online and offline (nothing is deleted)
- Platform admin: shops, payments, stop/reactivate, and each account's last connection, IP address and browser
- WhatsApp reminders, statement link and PDF, dark and light theme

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
