<?php

namespace App\Console\Commands;

use App\Models\IdentityDocument;
use App\Services\ActivityLogger;
use App\Services\IdentityDocuments;
use App\Services\Settings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('uwaka:purge-expired-documents {--force : Futa bila kuuliza}')]
#[Description('Futa vitambulisho vyote baada ya tarehe ya mwisho ya uhifadhi kupita.')]
class PurgeExpiredDocuments extends Command
{
    public function handle(Settings $settings, IdentityDocuments $documents, ActivityLogger $activity): int
    {
        $deadline = $settings->retentionDeadline();

        if ($deadline === null || $deadline->endOfDay()->isFuture()) {
            $this->info('Tarehe ya mwisho ya uhifadhi bado haijafika. Hakuna kilichofutwa.');

            return self::SUCCESS;
        }

        $count = IdentityDocument::query()->count();

        if ($count === 0) {
            $this->info('Hakuna vitambulisho vilivyobaki.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Futa vitambulisho {$count} kabisa?")) {
            return self::FAILURE;
        }

        IdentityDocument::query()->lazyById()->each(fn (IdentityDocument $document) => $documents->delete($document));

        $activity->log('retention.documents_purged', newValues: ['documents_deleted' => $count, 'retention_deadline' => $deadline->toDateString()]);

        $this->info("Vitambulisho {$count} vimefutwa.");

        return self::SUCCESS;
    }
}
