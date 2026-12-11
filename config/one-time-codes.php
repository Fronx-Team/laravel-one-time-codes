<?php

use Fronx\OneTimeCodes\Models\OneTimeCode;
use Fronx\OneTimeCodes\Notifications\VerificationCode;

return [
    'table' => 'one_time_codes',

    'model' => OneTimeCode::class,

    'notification' => VerificationCode::class,

    'length' => 6,

    'lifetime_in_minutes' => 10,

    'max_attempts' => 5,

    'enforce_origin' => true,

    'retention_in_days' => 30,
];
