<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['admin_id', 'action', 'subject_type', 'subject_id', 'old_values', 'new_values', 'ip_address'])]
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
        'participant.registered' => 'Mshiriki amejisajili',
        'participant.self_updated' => 'Mshiriki amehariri taarifa zake',
        'participant.updated' => 'Taarifa za mshiriki zimebadilishwa',
        'participant.document_replaced' => 'Kitambulisho kimebadilishwa',
        'participant.document_viewed' => 'Kitambulisho kimetazamwa',
        'participant.edit_link_regenerated' => 'Kiungo cha kuhariri kimetengenezwa upya',
        'participant.edit_link_revoked' => 'Viungo vya kuhariri vimesitishwa',
        'payment.recorded' => 'Mchango umerekodiwa',
        'payment.reversed' => 'Mchango umebatilishwa',
        'payment.corrected' => 'Mchango umesahihishwa',
        'settings.updated' => 'Mipangilio imebadilishwa',
        'settings.participant_password_changed' => 'Nenosiri la washiriki limebadilishwa',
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
