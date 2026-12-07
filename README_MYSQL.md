# PravaChiBot MySQL build

## What changed
- JSON storage moved to MySQL via PDO
- duplicate admin payment notification bug fixed
- production logging hardened
- token removed from source code, now loaded from `.env`
- user/course/lesson/payment/test/temp/support/step storage moved to DB
- current project data exported to `install.sql`

## Setup
1. Copy `.env.example` to `.env`
2. Fill `BOT_TOKEN`, `MAIN_ADMIN_ID`, MySQL credentials
3. Create the MySQL database
4. Import `install.sql`
5. Point webhook to `index.php`

## PHP requirement
- PHP 8.0+
- PDO MySQL enabled
- cURL enabled

## Alternative migration
If you want to migrate another JSON snapshot later, run:
`php migrate_json_to_mysql.php`

The script reads the old `data/` folder and writes into MySQL using the current schema.
