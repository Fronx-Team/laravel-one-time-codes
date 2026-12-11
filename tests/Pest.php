<?php

use Fronx\OneTimeCodes\Models\OneTimeCode;
use Fronx\OneTimeCodes\Tests\TestCase;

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
