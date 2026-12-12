<?php

namespace Fronx\OneTimeCodes\Notifications;

use Fronx\OneTimeCodes\Models\OneTimeCode;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerificationCode extends Notification
{
    public function __construct(
        public readonly OneTimeCode $oneTimeCode,
        public readonly string $plainCode,
    ) {}

    /**
     * Send the code through the channel it was issued for, so a channel is added by extending this notification.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return [$this->oneTimeCode->channel];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $codeLifetimeInMinutes = config()->integer('one-time-codes.lifetime_in_minutes');

        return (new MailMessage)
            ->subject('Your verification code')
            ->line("Your verification code is {$this->plainCode}.")
            ->line("It expires in {$codeLifetimeInMinutes} minutes.")
            ->line('If you did not ask for it, you can ignore this message.');
    }
}
