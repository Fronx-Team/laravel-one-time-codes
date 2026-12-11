<?php

namespace Fronx\OneTimeCodes\Models;

use BackedEnum;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * @property string $id
 * @property string $purpose
 * @property string $sent_to
 * @property string $channel
 * @property string $code
 * @property int $attempts
 * @property ?array<string, mixed> $origin_properties
 * @property Carbon $expires_at
 * @property ?Carbon $consumed_at
 */
class OneTimeCode extends Model
{
    use HasUuids, MassPrunable;

    /** @var list<string> */
    protected $fillable = [
        'purpose',
        'sent_to',
        'channel',
        'code',
        'attempts',
        'owner_type',
        'owner_id',
        'subject_type',
        'subject_id',
        'origin_properties',
        'expires_at',
        'consumed_at',
    ];

    public function getTable(): string
    {
        return config()->string('one-time-codes.table');
    }

    /**
     * Hash a code the way the column keeps it: peppered with the application key, so a leaked table hands out nothing,
     * then slow-hashed, so the key alone does not hand out six digits either.
     */
    public static function hashCode(string $plainCode): string
    {
        return Hash::make(self::pepper($plainCode));
    }

    public function matches(string $submittedCode): bool
    {
        return Hash::check(self::pepper($submittedCode), $this->code);
    }

    /**
     * Read the name a purpose or a channel is kept under, which the application may give as a backed enum.
     */
    public static function nameOf(string|BackedEnum $purposeOrChannel): string
    {
        return $purposeOrChannel instanceof BackedEnum ? (string) $purposeOrChannel->value : $purposeOrChannel;
    }

    /**
     * Get the model the code belongs to, which stays empty while the code only proves an address.
     *
     * @return MorphTo<Model, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the model the code unlocks, which stays empty when the code opens a session rather than an action.
     *
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function hasExpired(): bool
    {
        return ! $this->expires_at->isFuture();
    }

    public function hasBeenConsumed(): bool
    {
        return $this->consumed_at !== null;
    }

    public function hasAttemptsLeft(): bool
    {
        return $this->attempts < config()->integer('one-time-codes.max_attempts');
    }

    /**
     * Tell whether the code still answers, which it does until it is consumed, expires, or runs out of attempts.
     */
    public function isPending(): bool
    {
        return ! $this->hasBeenConsumed() && ! $this->hasExpired() && $this->hasAttemptsLeft();
    }

    /**
     * Keep an expired code for the retention period, so that a support request about a code that failed still finds it.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('expires_at', '<', now()->subDays(config()->integer('one-time-codes.retention_in_days')));
    }

    private static function pepper(string $plainCode): string
    {
        return hash_hmac('sha256', $plainCode, app(Encrypter::class)->getKey());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'origin_properties' => 'array',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }
}
