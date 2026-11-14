<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Participant;
use App\Models\Payment;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed fictional demo data for local development only. No real personal
     * information or identity documents are ever seeded. Administrators for
     * production must be created with `php artisan uwaka:create-admin`.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Seeder imezuiwa kwenye production.');

            return;
        }

        $admin = Admin::factory()->superAdmin()->create([
            'name' => 'Msimamizi wa Majaribio',
            'email' => 'msimamizi@example.test',
        ]);

        Participant::factory(12)->publiclyListed()->create()->each(function (Participant $participant, int $index) use ($admin) {
            $amounts = [[], [10000], [40000], [15000, 25000], [5000], [50000]];

            foreach ($amounts[$index % count($amounts)] as $amount) {
                Payment::factory()->for($participant)->create(['amount' => $amount, 'recorded_by' => $admin->id]);
            }
        });

        Participant::factory(4)->create();
    }
}
