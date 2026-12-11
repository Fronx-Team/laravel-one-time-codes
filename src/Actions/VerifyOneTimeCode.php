<?php

namespace Fronx\OneTimeCodes\Actions;

use BackedEnum;
use Fronx\OneTimeCodes\Enums\VerificationResultEnum;
use Fronx\OneTimeCodes\Models\OneTimeCode;
use Fronx\OneTimeCodes\OneTimeCodeVerification;
use Illuminate\Http\Request;

class VerifyOneTimeCode
{
    public function __construct(private readonly OneTimeCode $oneTimeCode) {}

    /**
     * Answer the code an address submits, and consume it once it is the right one.
     */
    public function handle(
        string|BackedEnum $purpose,
        string $sentTo,
        string $submittedCode,
        ?Request $request = null,
    ): OneTimeCodeVerification {
        $awaitedCode = $this->codeAwaitingAnAnswer($purpose, $sentTo);

        if ($awaitedCode === null) {
            return new OneTimeCodeVerification(VerificationResultEnum::NoPendingCode);
        }

        if ($awaitedCode->hasExpired()) {
            return new OneTimeCodeVerification(VerificationResultEnum::Expired, $awaitedCode);
        }

        if (! $awaitedCode->hasAttemptsLeft()) {
            return new OneTimeCodeVerification(VerificationResultEnum::AttemptsExhausted, $awaitedCode);
        }

        if (! $this->comesFromTheSameOrigin($awaitedCode, $request ?? request())) {
            return new OneTimeCodeVerification(VerificationResultEnum::DifferentOrigin, $awaitedCode);
        }

        if (! $awaitedCode->matches($submittedCode)) {
            return new OneTimeCodeVerification($this->countWrongAnswer($awaitedCode), $awaitedCode);
        }

        $awaitedCode->forceFill(['consumed_at' => now()])->save();

        return new OneTimeCodeVerification(VerificationResultEnum::Verified, $awaitedCode);
    }

    /**
     * Read the last code sent to the address, consumed codes aside, so that an expired one still says it expired.
     */
    private function codeAwaitingAnAnswer(string|BackedEnum $purpose, string $sentTo): ?OneTimeCode
    {
        return $this->oneTimeCode->newQuery()
            ->where('purpose', OneTimeCode::nameOf($purpose))
            ->where('sent_to', $sentTo)
            ->whereNull('consumed_at')
            ->latest('expires_at')
            ->first();
    }

    /**
     * Count a wrong answer, and burn the code once it has none left, so that a live code is never hammered.
     */
    private function countWrongAnswer(OneTimeCode $awaitedCode): VerificationResultEnum
    {
        $awaitedCode->increment('attempts');

        if ($awaitedCode->hasAttemptsLeft()) {
            return VerificationResultEnum::IncorrectCode;
        }

        $awaitedCode->forceFill(['consumed_at' => now()])->save();

        return VerificationResultEnum::AttemptsExhausted;
    }

    /**
     * Tell whether the answer comes from the device the code was asked from, which stops a code read out to someone else.
     */
    private function comesFromTheSameOrigin(OneTimeCode $awaitedCode, Request $request): bool
    {
        if (! config()->boolean('one-time-codes.enforce_origin')) {
            return true;
        }

        return $awaitedCode->origin_properties === ['ip' => $request->ip(), 'user_agent' => $request->userAgent()];
    }
}
