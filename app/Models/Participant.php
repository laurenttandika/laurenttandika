<?php

namespace App\Models;

use App\Enums\ContributionStatus;
use App\Support\ContributionSummary;
use App\Support\PhoneNumber;
use Database\Factories\ParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['registration_reference', 'full_name', 'phone_number', 'public_display_consent', 'consent_recorded_at', 'registered_at'])]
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
     * SQL expression for the participant's contribution obligation.
     */
    public const REQUIRED_AMOUNT_SQL = '(select coalesce(max(contributions.required_amount), 0) from contributions where contributions.participant_id = participants.id)';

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
            'public_display_consent' => 'boolean',
            'consent_recorded_at' => 'datetime',
            'registered_at' => 'datetime',
        ];
    }

    /**
     * @return HasOne<IdentityDocument, $this>
     */
    public function identityDocument(): HasOne
    {
        return $this->hasOne(IdentityDocument::class);
    }

    /**
     * @return HasOne<Contribution, $this>
     */
    public function contribution(): HasOne
    {
        return $this->hasOne(Contribution::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<ParticipantEditToken, $this>
     */
    public function editTokens(): HasMany
    {
        return $this->hasMany(ParticipantEditToken::class);
    }

    /**
     * @return MorphMany<ActivityLog, $this>
     */
    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }

    /**
     * Add "required_amount" and "paid_amount" columns computed from the
     * contribution obligation and valid payments.
     */
    #[Scope]
    protected function withContributionTotals(Builder $query): void
    {
        if ($query->getQuery()->columns === null) {
            $query->select('participants.*');
        }

        $query->selectRaw(self::REQUIRED_AMOUNT_SQL.' as required_amount')
            ->selectRaw(self::PAID_AMOUNT_SQL.' as paid_amount');
    }

    #[Scope]
    protected function whereContributionStatus(Builder $query, ContributionStatus $status): void
    {
        $paid = self::PAID_AMOUNT_SQL;
        $required = self::REQUIRED_AMOUNT_SQL;

        match ($status) {
            ContributionStatus::Completed => $query->whereRaw("{$paid} >= {$required}"),
            ContributionStatus::Partial => $query->whereRaw("{$paid} > 0 and {$paid} < {$required}"),
            ContributionStatus::Unpaid => $query->whereRaw("{$paid} = 0 and {$paid} < {$required}"),
        };
    }

    #[Scope]
    protected function publiclyListed(Builder $query): void
    {
        $query->where('public_display_consent', true);
    }

    /**
     * Search by name and, optionally, by phone number or registration reference.
     */
    #[Scope]
    protected function search(Builder $query, ?string $term, bool $includePrivateFields = false): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(function (Builder $query) use ($like, $term, $includePrivateFields) {
            $query->whereRaw("full_name like ? escape '\\'", [$like]);

            if ($includePrivateFields) {
                $query->orWhereRaw("registration_reference like ? escape '\\'", [strtoupper($like)]);

                $phone = PhoneNumber::normalize($term);

                if ($phone !== null) {
                    $query->orWhere('phone_number', $phone);
                } elseif (preg_match('/^\d{3,}$/', $term)) {
                    $query->orWhere('phone_number', 'like', '%'.$term.'%');
                }
            }
        });
    }

    /**
     * The participant's contribution figures, using pre-computed totals when
     * the query used withContributionTotals().
     */
    public function contributionSummary(): ContributionSummary
    {
        $attributes = $this->getAttributes();

        $required = array_key_exists('required_amount', $attributes)
            ? $attributes['required_amount']
            : $this->loadMissing('contribution')->contribution?->required_amount;

        $paid = array_key_exists('paid_amount', $attributes)
            ? $attributes['paid_amount']
            : $this->loadMissing('payments')->payments->whereNull('reversed_at')->sum('amount');

        return new ContributionSummary((int) $required, (int) $paid);
    }

    public function displayPhoneNumber(): string
    {
        return PhoneNumber::display($this->phone_number);
    }
}
