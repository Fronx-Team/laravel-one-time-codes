# Changelog

All notable changes to `laravel-one-time-codes` will be documented in this file.

## v1.0.0 - 2026-12-11

First stable release.

- Issue a one-time code for an address, with a purpose, an optional owner and an optional subject, and send it through any notification channel.
- Verify it once: wrong answers are counted and burn the code, an expired code says so, and an answer from another device is refused.
- Codes are peppered with the application key and hashed, never kept in clear.
- Expired codes are kept for a retention period, then pruned with `model:prune`.
