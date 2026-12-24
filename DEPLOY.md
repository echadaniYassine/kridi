# Deploying v3 (alwaysdata)

The live site runs `master`. v3 is on `feat/v3-real`: merge its pull request into `master` on GitHub first (a normal merge commit; the branch has no conflicts with master). Then run these in the alwaysdata SSH console, from the app folder.

## 1. Back up the database first

```sh
mysqldump --single-transaction --routines -h "$DB_HOST" -u "$DB_USERNAME" -p "$DB_DATABASE" | gzip > ~/kridi-before-v3-$(date +%F).sql.gz
```

## 2. Get the code and update

```sh
php artisan down
git checkout master
git pull --ff-only origin master          # after the v3 pull request is merged into master on GitHub
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan kridi:receipts                  # makes receipts for months already paid
php artisan optimize
php artisan up
```

`public/build` is committed, so no `npm` is needed on the server.

What the migrations change: client names are split into first/last name (a one-word name keeps an empty last name, filled on the next edit), cheques/guarantees and credit limits are removed, every existing shop gets `paid_until` = today + 1 month. A shop past that date is locked completely until you record a payment.

## 3. Production `.env`

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://kridi.alwaysdata.net
SESSION_SECURE_COOKIE=true
KRIDI_SUPPORT_PHONE=2126XXXXXXXX
```

Then `php artisan config:cache`.

After logging in, open `/admin/users`: your own line must show your real IP address. If every account shows the same address, it is the host's proxy: add `TRUSTED_PROXIES=*` to `.env` (only safe if the site is reachable through the host's proxy alone) and run `php artisan config:cache`.

## 4. Make yourself admin

Add `ADMIN_EMAIL` and `ADMIN_PASSWORD` to the production `.env` (a new, strong password, not the one from your computer), then:

```sh
php artisan config:cache
php artisan db:seed --class=AdminSeeder --force
```

(Or, for an account that already exists: `php artisan kridi:make-admin your@email`.)

Log in, turn on two-step login in Réglages, then open `/admin/shops`.

## 5. Daily backup

In alwaysdata: Advanced → Scheduled tasks, every day at 03:00:

```
cd ~/kridi && php artisan kridi:backup
```

Copies go to `storage/app/private/backups` (14 kept). Download one from time to time: a backup on the same server doesn't help if the server is lost.

## Rollback

```sh
php artisan down
git checkout <previous commit>
gunzip < ~/kridi-before-v3-YYYY-MM-DD.sql.gz | mysql -h "$DB_HOST" -u "$DB_USERNAME" -p "$DB_DATABASE"
php artisan optimize && php artisan up
```
