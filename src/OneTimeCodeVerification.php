<?php

namespace Fronx\OneTimeCodes;

use Fronx\OneTimeCodes\Enums\VerificationResultEnum;
use Fronx\OneTimeCodes\Models\OneTimeCode;

class OneTimeCodeVerification
{
    public function __construct(
        public readonly VerificationResultEnum $result,
        public readonly ?OneTimeCode $oneTimeCode = null,
    ) {}

    public function succeeded(): bool
    {
        return $this->result === VerificationResultEnum::Verified;
    }
}
