<?php

namespace App\Models;

use App\Enums\ContributionMode;
use App\Services\Settings;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

#[Fillable([
    'name', 'description', 'event_date', 'contribution_mode', 'default_amount', 'target_amount',
    'is_published', 'self_registration', 'requires_id', 'registration_open', 'editing_enabled',
    'public_list', 'show_expenses', 'privacy_notice', 'retention_deadline',
    'registration_deadline', 'contribution_deadline',
])]
#[RouteKey('slug')]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, HasUuids;

    protected static function booted(): void
    {
        static::creating(function (Event $event) {
            $event->slug ??= static::uniqueSlug($event->name);
        });
    }

    /**
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contribution_mode' => ContributionMode::class,
            'event_date' => 'date',
            'retention_deadline' => 'date',
            'registration_deadline' => 'date',
            'contribution_deadline' => 'date',
            'default_amount' => 'integer',
            'target_amount' => 'integer',
            'is_published' => 'boolean',
            'self_registration' => 'boolean',
            'requires_id' => 'boolean',
            'registration_open' => 'boolean',
            'editing_enabled' => 'boolean',
            'public_list' => 'boolean',
            'show_expenses' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Participant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class)->chaperone();
    }

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * @return MorphMany<ActivityLog, $this>
     */
    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Whether logged-in members can join this event themselves right now.
     */
    public function acceptsSelfRegistration(): bool
    {
        return $this->self_registration && $this->isRegistrationOpen();
    }

    /**
     * Registration is open when switched on and its deadline (inclusive) has not passed.
     */
    public function isRegistrationOpen(): bool
    {
        return $this->registration_open
            && ($this->registration_deadline === null || ! $this->registration_deadline->isBefore(today()));
    }

    #[Scope]
    protected function openForRegistration(Builder $query): void
    {
        $query->where('self_registration', true)
            ->where('registration_open', true)
            ->where(fn (Builder $query) => $query->whereNull('registration_deadline')->orWhereDate('registration_deadline', '>=', today()));
    }

    /**
     * True from the day after the contribution deadline.
     */
    public function isPastContributionDeadline(): bool
    {
        return $this->contribution_deadline !== null && $this->contribution_deadline->isBefore(today());
    }

    /**
     * Days left until the contribution deadline (0 on the day itself,
     * negative once passed), or null when there is no deadline.
     */
    public function contributionDaysLeft(): ?int
    {
        return $this->contribution_deadline === null
            ? null
            : (int) today()->diffInDays($this->contribution_deadline, false);
    }

    public function privacyNoticeText(): string
    {
        return $this->privacy_notice ?: app(Settings::class)->privacyNotice();
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'tukio', 100, '');
        $slug = $base;
        $suffix = 2;

        while (in_array($slug, ['jipya'], true) || static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
