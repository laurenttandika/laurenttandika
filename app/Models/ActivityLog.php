<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['admin_id', 'member_id', 'action', 'subject_type', 'subject_id', 'old_values', 'new_values', 'ip_address'])]
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * Swahili descriptions for logged actions.
     *
     * @var array<string, string>
     */
    public const ACTION_LABELS = [
        'admin.login' => 'Msimamizi ameingia',
        'admin.logout' => 'Msimamizi ametoka',
        'admin.created' => 'Msimamizi mpya ameongezwa',
        'admin.updated' => 'Taarifa za msimamizi zimebadilishwa',
        'event.created' => 'Tukio jipya limeundwa',
        'event.updated' => 'Mipangilio ya tukio imebadilishwa',
        'member.updated' => 'Taarifa za mwanachama zimebadilishwa',
        'member.signed_up' => 'Mwanachama amefungua akaunti',
        'member.login' => 'Mwanachama ameingia',
        'member.profile_updated' => 'Mwanachama amebadilisha wasifu wake',
        'member.password_changed' => 'Mwanachama amebadilisha nenosiri',
        'member.password_reset' => 'Nenosiri la mwanachama limerudishwa',
        'participant.registered' => 'Mwanachama ameomba kujiunga na tukio',
        'participant.approved' => 'Maombi ya kujiunga yameidhinishwa',
        'participant.rejected' => 'Maombi ya kujiunga yamekataliwa',
        'participants.imported' => 'Washiriki wamepakiwa kutoka faili',
        'member.verified' => 'Akaunti ya mwanachama imethibitishwa',
        'participant.added' => 'Mshiriki ameongezwa na msimamizi',
        'participant.self_updated' => 'Mshiriki amehariri taarifa zake',
        'participant.updated' => 'Taarifa za mshiriki zimebadilishwa',
        'participant.document_replaced' => 'Nyaraka zimebadilishwa',
        'participant.document_viewed' => 'Nyaraka zimetazamwa',
        'payment.recorded' => 'Mchango umerekodiwa',
        'payment.reversed' => 'Mchango umebatilishwa',
        'payment.corrected' => 'Mchango umesahihishwa',
        'expense.recorded' => 'Matumizi yamerekodiwa',
        'expense.reversed' => 'Matumizi yamebatilishwa',
        'settings.updated' => 'Mipangilio imebadilishwa',
        'export.excel' => 'Ripoti ya Excel imepakuliwa',
        'export.csv' => 'Ripoti ya CSV imepakuliwa',
        'export.pdf' => 'Ripoti ya PDF imepakuliwa',
        'export.payments' => 'Historia ya malipo imepakuliwa',
        'retention.documents_purged' => 'Vitambulisho vimefutwa kwa mujibu wa muda wa uhifadhi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Who performed the action, for display.
     */
    public function actorName(): string
    {
        return $this->admin?->name ?? $this->member?->full_name ?? 'Mfumo';
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function actionLabel(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }
}
