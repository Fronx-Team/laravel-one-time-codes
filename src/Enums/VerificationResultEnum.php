<?php

namespace Fronx\OneTimeCodes\Enums;

enum VerificationResultEnum: string
{
    case Verified = 'verified';

    case NoPendingCode = 'no_pending_code';

    case IncorrectCode = 'incorrect_code';

    case Expired = 'expired';

    case AttemptsExhausted = 'attempts_exhausted';

    case DifferentOrigin = 'different_origin';

    /**
     * Tell what to show the person, in words that never say whether the address has an account.
     */
    public function message(): string
    {
        return match ($this) {
            self::Verified => 'The code was accepted.',
            self::NoPendingCode => 'No code is waiting for an answer. Ask for a new one.',
            self::IncorrectCode => 'This code is not the one that was sent.',
            self::Expired => 'This code has expired. Ask for a new one.',
            self::AttemptsExhausted => 'Too many wrong codes. Ask for a new one.',
            self::DifferentOrigin => 'This code was asked for from another device. Ask for a new one here.',
        };
    }
}
