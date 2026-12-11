<?php

use Fronx\OneTimeCodes\Actions\IssueOneTimeCode;
use Fronx\OneTimeCodes\Models\OneTimeCode;
use Fronx\OneTimeCodes\Notifications\VerificationCode;
use Fronx\OneTimeCodes\Tests\Fixtures\Account;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
});

function issueLoginCode(string $sentTo = 'kim@example.com', string $channel = 'mail'): OneTimeCode
{
    return app(IssueOneTimeCode::class)->handle(purpose: 'login', sentTo: $sentTo, channel: $channel);
}

it('never keeps the code it sends', function () {
    $oneTimeCode = issueLoginCode();
    $plainCode = sentVerificationCode()->plainCode;

    expect($oneTimeCode->code)->not->toBe($plainCode)
        ->and($oneTimeCode->matches($plainCode))->toBeTrue()
        ->and($oneTimeCode->matches('000000'))->toBeFalse();
});

it('draws a code of the configured length, in digits only', function () {
    config()->set('one-time-codes.length', 4);

    issueLoginCode();

    expect(sentVerificationCode()->plainCode)->toHaveLength(4)->toMatch('/^\d+$/');
});

it('sends the code through the channel it was issued for', function () {
    issueLoginCode('+261340000000', 'vonage');

    Notification::assertSentOnDemand(
        VerificationCode::class,
        fn (VerificationCode $notification, array $channels, object $notifiable): bool => $channels === ['vonage']
            && $notifiable->routes['vonage'] === '+261340000000',
    );
});

it('retires the code the address was still waiting on', function () {
    $forgottenCode = issueLoginCode();
    $lastSentCode = issueLoginCode();

    expect($forgottenCode->refresh()->isPending())->toBeFalse()
        ->and($lastSentCode->isPending())->toBeTrue();
});

it('leaves the codes sent to another address alone', function () {
    $codeOfAnotherAddress = issueLoginCode('alex@example.com');

    issueLoginCode('kim@example.com');

    expect($codeOfAnotherAddress->refresh()->isPending())->toBeTrue();
});

it('records who the code is for and what it unlocks', function () {
    $signedInAccount = Account::create(['email' => 'kim@example.com']);
    $deletedAccount = Account::create(['email' => 'alex@example.com']);

    $oneTimeCode = app(IssueOneTimeCode::class)->handle(
        purpose: 'account.deletion',
        sentTo: 'kim@example.com',
        owner: $signedInAccount,
        subject: $deletedAccount,
    );

    expect($oneTimeCode->refresh()->owner)->toBeInstanceOf(Account::class)
        ->and($oneTimeCode->owner->id)->toBe($signedInAccount->id)
        ->and($oneTimeCode->subject->id)->toBe($deletedAccount->id)
        ->and($oneTimeCode->purpose)->toBe('account.deletion');
});

it('records where the code was asked from', function () {
    expect(issueLoginCode()->origin_properties)->toHaveKeys(['ip', 'user_agent']);
});

it('expires the code after the configured lifetime', function () {
    config()->set('one-time-codes.lifetime_in_minutes', 10);

    expect(issueLoginCode()->expires_at->diffInMinutes(now(), absolute: true))->toEqualWithDelta(10, 1);
});
