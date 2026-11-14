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

    protected static function booted(): void
    {
        static::creating(function (Member $member) {
            if ($member->password === null) {
                $member->password = self::defaultPassword($member->full_name);
                $member->must_change_password = true;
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
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * The starting password: the first name in capitals, e.g. "MARIA".
     */
    public static function defaultPassword(string $fullName): string
    {
        return mb_strtoupper(strtok(trim($fullName), ' ') ?: trim($fullName));
    }

    /**
     * Put the password back to the default and require a change at next login.
     */
    public function resetToDefaultPassword(): string
    {
        $password = self::defaultPassword($this->full_name);

        $this->forceFill([
            'password' => $password,
            'must_change_password' => true,
            'remember_token' => null,
        ])->save();

        return $password;
    }

    public function hasActivatedAccount(): bool
    {
        return ! $this->must_change_password;
    }

    public function isDefaultPassword(string $password): bool
    {
        return mb_strtoupper(trim($password)) === self::defaultPassword($this->full_name);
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
