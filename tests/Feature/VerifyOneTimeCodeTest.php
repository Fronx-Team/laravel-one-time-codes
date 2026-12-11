<?php

use Fronx\OneTimeCodes\Actions\VerifyOneTimeCode;
use Fronx\OneTimeCodes\Enums\VerificationResultEnum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
});

function verifyLoginCode(string $submittedCode, ?Request $request = null, string $sentTo = 'kim@example.com')
{
    return app(VerifyOneTimeCode::class)->handle(
        purpose: 'login',
        sentTo: $sentTo,
        submittedCode: $submittedCode,
        request: $request,
    );
}

function requestFromAnotherDevice(): Request
{
    return Request::create('/', 'POST', server: [
        'REMOTE_ADDR' => '203.0.113.7',
        'HTTP_USER_AGENT' => 'Another browser',
    ]);
}

it('accepts the code that was sent, and consumes it', function () {
    $oneTimeCode = issueLoginCode();

    $verification = verifyLoginCode(sentVerificationCode()->plainCode);

    expect($verification->succeeded())->toBeTrue()
        ->and($verification->oneTimeCode?->id)->toBe($oneTimeCode->id)
        ->and($oneTimeCode->refresh()->hasBeenConsumed())->toBeTrue();
});

it('refuses the same code twice', function () {
    issueLoginCode();
    $plainCode = sentVerificationCode()->plainCode;

    verifyLoginCode($plainCode);

    expect(verifyLoginCode($plainCode)->result)->toBe(VerificationResultEnum::NoPendingCode);
});

it('says nothing is waiting when no code was asked for', function () {
    expect(verifyLoginCode('123456')->result)->toBe(VerificationResultEnum::NoPendingCode);
});

it('counts a wrong answer', function () {
    $oneTimeCode = issueLoginCode();

    expect(verifyLoginCode('000000')->result)->toBe(VerificationResultEnum::IncorrectCode)
        ->and($oneTimeCode->refresh()->attempts)->toBe(1);
});

it('burns the code once its attempts run out, even for the right one', function () {
    config()->set('one-time-codes.max_attempts', 3);

    issueLoginCode();
    $plainCode = sentVerificationCode()->plainCode;

    expect(verifyLoginCode('000000')->result)->toBe(VerificationResultEnum::IncorrectCode)
        ->and(verifyLoginCode('000000')->result)->toBe(VerificationResultEnum::IncorrectCode)
        ->and(verifyLoginCode('000000')->result)->toBe(VerificationResultEnum::AttemptsExhausted)
        ->and(verifyLoginCode($plainCode)->result)->toBe(VerificationResultEnum::NoPendingCode);
});

it('says the code expired rather than hiding it', function () {
    config()->set('one-time-codes.lifetime_in_minutes', 10);

    issueLoginCode();
    $plainCode = sentVerificationCode()->plainCode;

    $this->travel(11)->minutes();

    expect(verifyLoginCode($plainCode)->result)->toBe(VerificationResultEnum::Expired);
});

it('refuses an answer from another device, without counting it as a wrong code', function () {
    $oneTimeCode = issueLoginCode();
    $plainCode = sentVerificationCode()->plainCode;

    expect(verifyLoginCode($plainCode, requestFromAnotherDevice())->result)->toBe(VerificationResultEnum::DifferentOrigin)
        ->and($oneTimeCode->refresh()->attempts)->toBe(0)
        ->and($oneTimeCode->isPending())->toBeTrue();
});

it('accepts an answer from another device once the origin is no longer enforced', function () {
    config()->set('one-time-codes.enforce_origin', false);

    issueLoginCode();

    expect(verifyLoginCode(sentVerificationCode()->plainCode, requestFromAnotherDevice())->succeeded())->toBeTrue();
});

it('never answers with the code of another address', function () {
    issueLoginCode('alex@example.com');

    expect(verifyLoginCode(sentVerificationCode()->plainCode)->result)->toBe(VerificationResultEnum::NoPendingCode);
});
