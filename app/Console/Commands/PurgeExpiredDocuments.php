<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\IdentityDocument;
use App\Services\ActivityLogger;
use App\Services\IdentityDocuments;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

#[Signature('uwaka:purge-expired-documents {--force : Futa bila kuuliza}')]
#[Description('Futa vitambulisho vya matukio ambayo tarehe ya mwisho ya uhifadhi imepita.')]
class PurgeExpiredDocuments extends Command
{
    public function handle(IdentityDocuments $documents, ActivityLogger $activity): int
    {
        $events = Event::query()
            ->whereNotNull('retention_deadline')
            ->whereDate('retention_deadline', '<', today())
            ->get();

        $deletedTotal = 0;

        foreach ($events as $event) {
            $query = IdentityDocument::query()->whereHas('participant', fn (Builder $query) => $query->where('event_id', $event->id));
            $count = $query->count();

            if ($count === 0) {
                continue;
            }

            if (! $this->option('force') && ! $this->confirm("Futa vitambulisho {$count} vya \"{$event->name}\" kabisa?")) {
                continue;
            }

            $query->lazyById()->each(fn (IdentityDocument $document) => $documents->delete($document));

            $activity->log('retention.documents_purged', $event, newValues: [
                'documents_deleted' => $count,
                'retention_deadline' => $event->retention_deadline->toDateString(),
            ]);

            $deletedTotal += $count;
            $this->info("{$event->name}: vitambulisho {$count} vimefutwa.");
        }

        if ($deletedTotal === 0) {
            $this->info('Hakuna vitambulisho vilivyofikia muda wa kufutwa.');
        }

        return self::SUCCESS;
    }
}
