<?php

use Fronx\OneTimeCodes\Models\OneTimeCode;
use Fronx\OneTimeCodes\Notifications\VerificationCode;
use Fronx\OneTimeCodes\Tests\TestCase;
use Illuminate\Support\Facades\Notification;

uses(TestCase::class)->in(__DIR__);

/**
 * Store a code that still answers, unless the given attributes say otherwise.
 *
 * @param  array<string, mixed>  $attributes
 */
function createOneTimeCode(array $attributes = []): OneTimeCode
{
    return OneTimeCode::create([
        'purpose' => 'login',
        'sent_to' => 'kim@example.com',
        'channel' => 'mail',
        'code' => 'the-hash-of-the-code',
        'expires_at' => now()->addMinutes(10),
        ...$attributes,
    ]);
}

/**
 * Read the code that was actually sent, the only place the plain code ever appears.
 */
function sentVerificationCode(): VerificationCode
{
    $sentNotification = null;

    Notification::assertSentOnDemand(VerificationCode::class, function (VerificationCode $notification) use (&$sentNotification) {
        $sentNotification = $notification;

        return true;
    });

    return $sentNotification;
}
