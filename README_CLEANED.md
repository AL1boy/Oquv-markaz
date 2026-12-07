# Cleaned build

## What was cleaned
- removed duplicate `ensureUserExists()` declaration that caused runtime fatal error
- fixed course assignment/removal logic so one course action does not wipe all user courses/progress
- added Telegram webhook secret header support via `TELEGRAM_WEBHOOK_SECRET`
- added missing admin checks for test settings callbacks
- reduced repeated schema bootstrap work with a one-time marker file
- switched backup self-call secret from query string to request header
- removed production-like user/payment/result/temp/support snapshots and cleared logs

## Before deploy
1. Copy `.env.example` to `.env`
2. Fill `BOT_TOKEN`, `MAIN_ADMIN_ID`, DB credentials
3. Set `TELEGRAM_WEBHOOK_SECRET` and configure the same secret in Telegram webhook setup
4. Verify MySQL user has required permissions
5. Test webhook and admin flows on staging first

## Notes
- This build was lint-checked.
- A minimal include-level smoke test passed.
- Full end-to-end runtime test was not possible without your real DB and Telegram webhook environment.
