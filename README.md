# Laravel One Time Codes

[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/Fronx-Team/laravel-one-time-codes/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/Fronx-Team/laravel-one-time-codes/actions?query=workflow%3Arun-tests+branch%3Amain)
[![Latest Version on Packagist](https://img.shields.io/packagist/v/fronx/laravel-one-time-codes.svg?style=flat-square)](https://packagist.org/packages/fronx/laravel-one-time-codes)

One-time codes for Laravel: issue a short code, send it through any notification channel, and verify it once.

```php
app(IssueOneTimeCode::class)->handle(purpose: 'login', sentTo: 'kim@example.com');

$verification = app(VerifyOneTimeCode::class)->handle(
    purpose: 'login',
    sentTo: 'kim@example.com',
    submittedCode: $request->string('code')->value(),
);

if ($verification->succeeded()) {
    // the address has just proved itself
}
```

It differs from the other one-time password packages on two points, and both come from real needs:

- **A code is issued to an address, not to a model.** An email address may not identify a single account yet — in a multi-tenant application the same address can hold an account in several tenants. The code proves the address; choosing the account comes after. A model can still be attached when there is one.
- **A code says what it is for.** Each code carries a purpose, and an optional subject it relates to, so the same mechanism signs someone in and confirms a sensitive action.

## Installation

```bash
composer require fronx/laravel-one-time-codes
```

Publish the migration and run it:

```bash
php artisan vendor:publish --tag="one-time-codes-migrations"
php artisan migrate
```

Publish the config file to change its defaults:

```bash
php artisan vendor:publish --tag="one-time-codes-config"
```

## Issuing a code

```php
use Fronx\OneTimeCodes\Actions\IssueOneTimeCode;

app(IssueOneTimeCode::class)->handle(
    purpose: OneTimeCodePurposeEnum::Login,
    sentTo: 'kim@example.com',
    channel: 'mail',
    owner: $signedInAccount,
    subject: $deletedWorkspace,
);
```

`purpose` and `channel` take a string or any backed enum, so the purposes stay yours to name. `owner` is who the code belongs to, and `subject` what it unlocks; both stay empty when the code only proves an address, as a login code does.

Issuing a code **retires the one the address was still waiting on**, so only the last code sent answers. The retired row stays, which is what lets the history be read, and pruned.

The code itself never leaves the action: it is hashed on its way to the database, and handed to the notification on its way out.

## Verifying a code

```php
use Fronx\OneTimeCodes\Actions\VerifyOneTimeCode;

$verification = app(VerifyOneTimeCode::class)->handle(
    purpose: OneTimeCodePurposeEnum::Login,
    sentTo: 'kim@example.com',
    submittedCode: $submittedCode,
);

$verification->succeeded();     // bool
$verification->result;          // VerificationResultEnum
$verification->oneTimeCode;     // the row that answered, to read its owner or its subject
```

| Result | What happened |
| --- | --- |
| `Verified` | the code was the one sent, and it has just been consumed |
| `NoPendingCode` | nothing is waiting for an answer: none was asked for, or the last one was used |
| `IncorrectCode` | a wrong code, counted against the attempts |
| `Expired` | the code was the right one, too late |
| `AttemptsExhausted` | the attempts ran out, and the code was burned |
| `DifferentOrigin` | the answer came from another device than the one that asked |

Each case carries a `message()` for the screen. **On a login screen, do not use them as they are**: telling the reasons apart tells whether the address has an account at all. Give one answer for every refusal there, and keep the reasons for a flow where the person is already signed in.

## What protects a code

**It is never stored in clear.** It is peppered with the application key, then hashed:

```php
Hash::make(hash_hmac('sha256', $plainCode, app(Encrypter::class)->getKey()));
```

A leaked table hands out nothing without the key, and the key alone does not hand out six digits either.

**Wrong answers are counted, and the code burns.** Six digits is a million values; without a ceiling a live code is simply hammered. Each wrong answer raises `attempts`, and the code is consumed once they run out — `max_attempts`, five by default. The HTTP throttle is yours to add on the route; the package counts what a code itself allows.

**A code answers from where it was asked.** The IP and the user agent of the request are kept, and an answer from elsewhere is refused without counting an attempt, which stops a code read out to someone on the phone. A change of network invalidates the code, so `enforce_origin` turns it off.

## Sending through another channel

The channel is decided when the code is issued, and the notification follows it:

```php
public function via(object $notifiable): array
{
    return [$this->oneTimeCode->channel];
}
```

To send by SMS, extend the notification, add the method of its channel, and name your class in the config file:

```php
namespace App\Notifications;

use Fronx\OneTimeCodes\Notifications\VerificationCode;

class WorkspaceVerificationCode extends VerificationCode
{
    public function toVonage(object $notifiable): VonageMessage
    {
        return (new VonageMessage)->content("Your code is {$this->plainCode}.");
    }
}
```

```php
'notification' => App\Notifications\WorkspaceVerificationCode::class,
```

Then issue the code with that channel:

```php
app(IssueOneTimeCode::class)->handle(purpose: 'login', sentTo: $phoneNumber, channel: 'vonage');
```

The code is sent on demand, to the address the row carries, so what the row says is where it went.

## Using your own model

The package reads its model from the config file, so an application that needs its own — a multi-tenant one, for instance — extends it and names its class:

```php
namespace App\Models;

use Fronx\OneTimeCodes\Models\OneTimeCode as BaseOneTimeCode;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class OneTimeCode extends BaseOneTimeCode
{
    use BelongsToTenant;
}
```

```php
'model' => App\Models\OneTimeCode::class,
```

The published migration is yours too: add the columns your model needs to it.

## Pruning

Codes are kept after they expire, so that a support request about a code that failed still finds it, then pruned:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('model:prune', ['--model' => [OneTimeCode::class]])->daily();
```

`retention_in_days` says how long they are kept, thirty days by default.

## Configuration

| Key | Default | What it sets |
| --- | --- | --- |
| `table` | `one_time_codes` | the table the codes are kept in |
| `model` | `OneTimeCode::class` | the model to read and write them with |
| `notification` | `VerificationCode::class` | the notification that carries a code |
| `length` | `6` | how many digits a code has |
| `lifetime_in_minutes` | `10` | how long a code answers |
| `max_attempts` | `5` | how many wrong answers burn it |
| `enforce_origin` | `true` | whether an answer must come from the device that asked |
| `retention_in_days` | `30` | how long an expired code is kept before pruning |

## Testing

```bash
composer test
```

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
