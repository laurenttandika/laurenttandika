<?php

namespace App\Models;

use App\Enums\ContributionMode;
use App\Enums\DocumentRequirement;
use App\Enums\DocumentType;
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
    'is_published', 'self_registration', 'document_requirement', 'other_document_label', 'other_document_types',
    'registration_open', 'editing_enabled',
    'public_list', 'show_expenses', 'privacy_notice', 'retention_deadline',
    'registration_deadline', 'contribution_deadline',
])]
#[RouteKey('slug')]
class Event extends Model
{
    /**
     * File types administrators can allow for "other" documents.
     *
     * @var list<string>
     */
    public const DOCUMENT_FILE_TYPES = ['jpg', 'png', 'pdf'];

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
            'document_requirement' => DocumentRequirement::class,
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

    /**
     * Participants whose membership has been approved (confirmed members).
     *
     * @return HasMany<Participant, $this>
     */
    public function approvedParticipants(): HasMany
    {
        return $this->participants()->approved();
    }

    public function documentRequirement(): DocumentRequirement
    {
        return $this->document_requirement ?? DocumentRequirement::None;
    }

    public function requiresIdImage(): bool
    {
        return $this->documentRequirement()->requiresIdImage();
    }

    public function requiresOtherDocument(): bool
    {
        return $this->documentRequirement()->requiresOtherDocument();
    }

    /**
     * @return list<DocumentType>
     */
    public function requiredDocumentTypes(): array
    {
        return $this->documentRequirement()->documentTypes();
    }

    public function requiresDocuments(): bool
    {
        return $this->requiredDocumentTypes() !== [];
    }

    /**
     * What participants see as the name of a document type for this event.
     */
    public function documentLabel(DocumentType $type): string
    {
        return $type === DocumentType::Other && filled($this->other_document_label)
            ? $this->other_document_label
            : $type->label();
    }

    /**
     * File extensions accepted for a document type. ID images always accept
     * JPG, PNG and PDF; other documents use the event's configured types.
     *
     * @return list<string>
     */
    public function allowedDocumentExtensions(DocumentType $type): array
    {
        $configured = $type === DocumentType::Other
            ? array_values(array_intersect(self::DOCUMENT_FILE_TYPES, explode(',', (string) $this->other_document_types)))
            : [];

        $types = $configured !== [] ? $configured : self::DOCUMENT_FILE_TYPES;

        return in_array('jpg', $types, true) ? [...$types, 'jpeg'] : $types;
    }

    /**
     * Whether members must fill in anything to join (documents or an ahadi).
     */
    public function needsJoinDetails(): bool
    {
        return $this->requiresDocuments() || $this->contribution_mode === ContributionMode::Pledge;
    }

    /**
     * The public, shareable registration link (e.g. /jisajili/safari-morogoro).
     */
    public function registrationUrl(): string
    {
        return route('events.join', $this);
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
