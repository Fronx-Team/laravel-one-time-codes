<?php

use Fronx\OneTimeCodes\Models\OneTimeCode;

it('answers while it is neither consumed nor expired', function () {
    expect(createOneTimeCode()->isPending())->toBeTrue();
});

it('stops answering once it has been consumed', function () {
    expect(createOneTimeCode(['consumed_at' => now()])->isPending())->toBeFalse();
});

it('stops answering once it has expired', function () {
    expect(createOneTimeCode(['expires_at' => now()->subMinute()])->isPending())->toBeFalse();
});

it('stops answering once its attempts run out', function () {
    config()->set('one-time-codes.max_attempts', 5);

    expect(createOneTimeCode(['attempts' => 4])->isPending())->toBeTrue()
        ->and(createOneTimeCode(['attempts' => 5])->isPending())->toBeFalse();
});

it('prunes a code only once the retention period has passed', function () {
    config()->set('one-time-codes.retention_in_days', 30);

    createOneTimeCode(['expires_at' => now()->subDays(29)]);
    $prunedCode = createOneTimeCode(['expires_at' => now()->subDays(31)]);

    expect((new OneTimeCode)->prunable()->pluck('id')->all())->toBe([$prunedCode->id]);
});

it('keeps the address and the channel the code was sent through', function () {
    $oneTimeCode = createOneTimeCode(['sent_to' => '+261340000000', 'channel' => 'vonage']);

    expect($oneTimeCode->fresh()->only(['sent_to', 'channel']))->toBe([
        'sent_to' => '+261340000000',
        'channel' => 'vonage',
    ]);
});
