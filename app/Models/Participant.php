<?php

namespace App\Models;

use App\Enums\ContributionStatus;
use App\Enums\DocumentType;
use App\Enums\MembershipStatus;
use App\Support\ContributionSummary;
use Database\Factories\ParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A member's participation in one event, with their expected amount
 * (fixed amount or ahadi; null for voluntary events). Membership approval
 * (status) and document completion are tracked separately.
 */
#[Fillable(['registration_reference', 'expected_amount', 'public_display_consent', 'consent_recorded_at', 'registered_at'])]
#[RouteKey('uuid')]
class Participant extends Model
{
    /** @use HasFactory<ParticipantFactory> */
    use HasFactory, HasUuids;

    /**
     * SQL expression for the sum of valid (non-reversed) payments.
     */
    public const PAID_AMOUNT_SQL = '(select coalesce(sum(payments.amount), 0) from payments where payments.participant_id = participants.id and payments.reversed_at is null)';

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
            'status' => MembershipStatus::class,
            'reviewed_at' => 'datetime',
            'expected_amount' => 'integer',
            'public_display_consent' => 'boolean',
            'consent_recorded_at' => 'datetime',
            'registered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * The administrator who approved or rejected the application.
     *
     * @return BelongsTo<Admin, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    /**
     * @return HasMany<IdentityDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(IdentityDocument::class);
    }

    /**
     * @return HasOne<IdentityDocument, $this>
     */
    public function identityDocument(): HasOne
    {
        return $this->hasOne(IdentityDocument::class)->where('type', DocumentType::Id->value);
    }

    /**
     * @return HasOne<IdentityDocument, $this>
     */
    public function otherDocument(): HasOne
    {
        return $this->hasOne(IdentityDocument::class)->where('type', DocumentType::Other->value);
    }

    public function document(DocumentType $type): ?IdentityDocument
    {
        return $this->loadMissing('documents')->documents->firstWhere('type', $type);
    }

    /**
     * Documents the event requires that this participant has not uploaded yet.
     *
     * @return list<DocumentType>
     */
    public function missingDocumentTypes(): array
    {
        return array_values(array_filter(
            $this->event->requiredDocumentTypes(),
            fn (DocumentType $type) => $this->document($type) === null,
        ));
    }

    public function hasAllRequiredDocuments(): bool
    {
        return $this->missingDocumentTypes() === [];
    }

    public function isApproved(): bool
    {
        return $this->status === MembershipStatus::Approved;
    }

    public function isPending(): bool
    {
        return $this->status === MembershipStatus::Pending;
    }

    public function isRejected(): bool
    {
        return $this->status === MembershipStatus::Rejected;
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return MorphMany<ActivityLog, $this>
     */
    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }

    /**
     * The member's name (read-only here; update the member instead).
     *
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => (string) $this->member?->full_name);
    }

    /**
     * Add a "paid_amount" column with the sum of valid payments.
     */
    #[Scope]
    protected function withPaidAmount(Builder $query): void
    {
        if ($query->getQuery()->columns === null) {
            $query->select('participants.*');
        }

        $query->selectRaw(self::PAID_AMOUNT_SQL.' as paid_amount');
    }

    /**
     * Filter by status. After the deadline everyone who still owes is
     * overdue, so "partial" and "unpaid" no longer match anyone.
     */
    #[Scope]
    protected function whereContributionStatus(Builder $query, ContributionStatus $status, bool $pastDeadline = false): void
    {
        $paid = self::PAID_AMOUNT_SQL;

        $query->whereNotNull('participants.expected_amount');

        if ($status === ContributionStatus::Completed) {
            $query->whereRaw("{$paid} >= participants.expected_amount");

            return;
        }

        if ($pastDeadline) {
            $status === ContributionStatus::Overdue
                ? $query->whereRaw("{$paid} < participants.expected_amount")
                : $query->whereRaw('1 = 0');

            return;
        }

        match ($status) {
            ContributionStatus::Partial => $query->whereRaw("{$paid} > 0 and {$paid} < participants.expected_amount"),
            ContributionStatus::Unpaid => $query->whereRaw("{$paid} = 0 and {$paid} < participants.expected_amount"),
            ContributionStatus::Overdue => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * Confirmed event members only.
     */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('participants.status', MembershipStatus::Approved->value);
    }

    #[Scope]
    protected function withStatus(Builder $query, MembershipStatus $status): void
    {
        $query->where('participants.status', $status->value);
    }

    #[Scope]
    protected function publiclyListed(Builder $query): void
    {
        $query->where('participants.public_display_consent', true);
    }

    /**
     * Search by member name, and optionally phone number or reference.
     */
    #[Scope]
    protected function search(Builder $query, ?string $term, bool $includePrivateFields = false): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term, $includePrivateFields) {
            $query->whereHas('member', fn (Builder $member) => $member->search($term, $includePrivateFields));

            if ($includePrivateFields) {
                $query->orWhereRaw("participants.registration_reference like ? escape '\\'", ['%'.strtoupper(addcslashes($term, '%_\\')).'%']);
            }
        });
    }

    #[Scope]
    protected function orderByMemberName(Builder $query): void
    {
        $query->orderBy(Member::query()->select('full_name')->whereColumn('members.id', 'participants.member_id'));
    }

    /**
     * Contribution figures, using the pre-computed paid amount when present.
     */
    public function contributionSummary(): ContributionSummary
    {
        $attributes = $this->getAttributes();

        $paid = array_key_exists('paid_amount', $attributes)
            ? $attributes['paid_amount']
            : $this->loadMissing('payments')->payments->whereNull('reversed_at')->sum('amount');

        return new ContributionSummary($this->expected_amount, (int) $paid, (bool) $this->event?->isPastContributionDeadline());
    }
}
