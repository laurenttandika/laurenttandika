<?php

namespace App\Models;

use App\Support\PhoneNumber;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * A UWAKA member and their account. Members log in with their phone number,
 * which is never shown publicly. One member can take part in many events.
 */
#[Fillable(['full_name', 'phone_number', 'email'])]
#[Hidden(['password', 'remember_token'])]
#[RouteKey('uuid')]
class Member extends Authenticatable
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, HasUuids;

    /**
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * The shared starting password for imported accounts and for people who
     * leave the password blank when registering.
     */
    public const DEFAULT_PASSWORD = '12345678';

    public const MIN_PASSWORD_LENGTH = 6;

    protected static function booted(): void
    {
        static::creating(function (Member $member) {
            if ($member->password === null) {
                $member->password = self::DEFAULT_PASSWORD;
                $member->uses_default_password = true;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'uses_default_password' => 'boolean',
            'verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Set the password, falling back to the default when none is given.
     * Choosing a personal password at account creation verifies the account,
     * because the person creating it is the one who chose the password.
     */
    public function assignPassword(?string $password, bool $verifyIfPersonal = false): void
    {
        $password = filled($password) ? $password : self::DEFAULT_PASSWORD;
        $isDefault = $this->isDefaultPassword($password);

        $this->forceFill([
            'password' => $password,
            'uses_default_password' => $isDefault,
        ]);

        if ($isDefault) {
            $this->verified_at = null;
        } elseif ($verifyIfPersonal) {
            $this->verified_at ??= now();
        }
    }

    /**
     * Put the password back to the default (12345678); existing sessions end.
     * The account then needs administrator verification again for sensitive actions.
     */
    public function resetToDefaultPassword(): string
    {
        $this->forceFill([
            'password' => self::DEFAULT_PASSWORD,
            'uses_default_password' => true,
            'verified_at' => null,
            'remember_token' => null,
        ])->save();

        return self::DEFAULT_PASSWORD;
    }

    /**
     * Shared or guessable passwords: 12345678, or the first name in capitals
     * (the default used for accounts created before this rule).
     */
    public function isDefaultPassword(string $password): bool
    {
        if ($password === self::DEFAULT_PASSWORD) {
            return true;
        }

        $firstName = strtok(trim((string) $this->full_name), ' ') ?: trim((string) $this->full_name);

        return $firstName !== '' && mb_strtoupper(trim($password)) === mb_strtoupper($firstName);
    }

    /**
     * Because the default password is shared and phone numbers are widely
     * known, logging in is not enough for sensitive actions (replacing
     * uploaded documents, changing the phone number). Those need an account
     * with a personal password whose holder is verified: they chose it when
     * creating the account, or an administrator confirmed them.
     */
    public function canManageSensitiveDetails(): bool
    {
        return $this->verified_at !== null && ! $this->uses_default_password;
    }

    public function canLogIn(): bool
    {
        return $this->phone_number !== null && $this->password !== null;
    }

    /**
     * @return HasMany<Participant, $this>
     */
    public function participations(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    /**
     * @return MorphMany<ActivityLog, $this>
     */
    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }

    /**
     * Search by name, or by phone number when the term looks like one.
     */
    #[Scope]
    protected function search(Builder $query, ?string $term, bool $includePhone = true): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term, $includePhone) {
            $query->whereRaw("members.full_name like ? escape '\\'", ['%'.addcslashes($term, '%_\\').'%']);

            if (! $includePhone) {
                return;
            }

            $phone = PhoneNumber::normalize($term);

            if ($phone !== null) {
                $query->orWhere('members.phone_number', $phone);
            } elseif (preg_match('/^\d{3,}$/', $term)) {
                $query->orWhere('members.phone_number', 'like', '%'.$term.'%');
            }
        });
    }

    public function displayPhoneNumber(): string
    {
        return PhoneNumber::display($this->phone_number);
    }
}
