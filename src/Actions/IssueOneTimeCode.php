<?php

namespace Fronx\OneTimeCodes\Actions;

use BackedEnum;
use Fronx\OneTimeCodes\Models\OneTimeCode;
use Fronx\OneTimeCodes\Notifications\VerificationCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class IssueOneTimeCode
{
    public function __construct(private readonly OneTimeCode $oneTimeCode) {}

    /**
     * Issue a code for an address, send it there, and retire the one that address was still waiting on.
     */
    public function handle(
        string|BackedEnum $purpose,
        string $sentTo,
        string|BackedEnum $channel = 'mail',
        ?Model $owner = null,
        ?Model $subject = null,
        ?Request $request = null,
    ): OneTimeCode {
        $purposeName = $this->nameOf($purpose);
        $channelName = $this->nameOf($channel);

        $this->retireCodesStillWaitedOn($purposeName, $sentTo);

        $plainCode = $this->generatePlainCode();

        $oneTimeCode = $this->oneTimeCode->newInstance([
            'purpose' => $purposeName,
            'sent_to' => $sentTo,
            'channel' => $channelName,
            'code' => OneTimeCode::hashCode($plainCode),
            'expires_at' => now()->addMinutes(config()->integer('one-time-codes.lifetime_in_minutes')),
            'origin_properties' => $this->originPropertiesOf($request ?? request()),
        ]);

        $oneTimeCode->owner()->associate($owner);
        $oneTimeCode->subject()->associate($subject);
        $oneTimeCode->save();

        Notification::route($channelName, $sentTo)->notify(
            app(VerificationCode::class, ['oneTimeCode' => $oneTimeCode, 'plainCode' => $plainCode]),
        );

        return $oneTimeCode;
    }

    /**
     * Draw a code from a cryptographic source, padded so that every code shows the same number of digits.
     */
    private function generatePlainCode(): string
    {
        $digitCount = config()->integer('one-time-codes.length');

        return str_pad((string) random_int(0, 10 ** $digitCount - 1), $digitCount, '0', STR_PAD_LEFT);
    }

    /**
     * Expire the codes the address is still waiting on, so only the code just sent answers.
     */
    private function retireCodesStillWaitedOn(string $purpose, string $sentTo): void
    {
        $this->oneTimeCode->newQuery()
            ->where('purpose', $purpose)
            ->where('sent_to', $sentTo)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->update(['expires_at' => now()]);
    }

    /**
     * @return array{ip: ?string, user_agent: ?string}
     */
    private function originPropertiesOf(Request $request): array
    {
        return ['ip' => $request->ip(), 'user_agent' => $request->userAgent()];
    }

    private function nameOf(string|BackedEnum $value): string
    {
        return $value instanceof BackedEnum ? (string) $value->value : $value;
    }
}
