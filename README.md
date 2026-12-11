# Laravel One Time Codes

[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/Fronx-Team/laravel-one-time-codes/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/Fronx-Team/laravel-one-time-codes/actions?query=workflow%3Arun-tests+branch%3Amain)

One-time codes for Laravel: issue a short code, send it through any notification channel, and verify it once.

It differs from the other one-time password packages on two points, and both come from real needs:

- **A code can be issued to an address, not only to a model.** An email address may not identify a single account yet — in a multi-tenant application the same address can hold an account in several tenants. The code proves the address; choosing the account comes after.
- **A code says what it is for.** Each code carries a purpose, and an optional subject it relates to, so the same mechanism signs someone in and confirms a sensitive action.

Codes are stored hashed, never in plain text, they count their failed attempts and burn themselves once the attempts run out, and they are pruned once expired.

## Installation

Install the package with Composer:

```bash
composer require fronx/laravel-one-time-codes
```

## Testing

```bash
composer test
```

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
