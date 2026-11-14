<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Event;
use App\Models\Expense;
use App\Models\Member;
use App\Models\Participant;
use App\Models\Payment;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Fictional demo data for local development only. No real personal
     * information or identity documents are seeded.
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

        Member::factory()->activated('Maria2026!')->create(['full_name' => 'Maria Goreti Mushi', 'phone_number' => '+255712345678']);
        Member::factory(13)->create();
        Member::factory(4)->withoutPhone()->create();
        $members = Member::all();

        $safari = Event::factory()->fixed(40000)->withSelfRegistration()->create([
            'name' => 'Safari ya Morogoro',
            'description' => 'Safari ya Uinjilishaji kwa Njia ya Uimbaji',
            'event_date' => now()->addMonth()->toDateString(),
            'registration_deadline' => now()->addDays(14)->toDateString(),
            'contribution_deadline' => now()->addDays(5)->toDateString(),
        ]);

        $visiga = Event::factory()->create([
            'name' => 'Twende Zetu Visiga',
            'target_amount' => 1500000,
        ]);

        $harambee = Event::factory()->pledge()->create([
            'name' => 'Harambee ya Kwaya',
            'contribution_deadline' => now()->subDays(2)->toDateString(),
        ]);

        foreach ($members->take(12) as $index => $member) {
            $participant = Participant::factory()->forEvent($safari)->for($member)->publiclyListed()->create();
            $this->pay($participant, $admin, [[], [10000], [40000], [15000, 25000], [5000], [50000]][$index % 6]);
        }

        foreach ($members->slice(4) as $index => $member) {
            $participant = Participant::factory()->forEvent($visiga)->for($member)->state(['public_display_consent' => $index % 5 !== 0])->create();
            $this->pay($participant, $admin, [[20000], [50000], [10000, 5000], [100000]][$index % 4]);
        }

        foreach ($members->take(8) as $index => $member) {
            $participant = Participant::factory()->forEvent($harambee)->for($member)->publiclyListed()->create(['expected_amount' => [50000, 100000, 30000, 200000][$index % 4]]);
            $this->pay($participant, $admin, [[], [50000], [10000], [200000]][$index % 4]);
        }

        Expense::factory()->for($visiga)->create(['amount' => 250000, 'description' => 'Nauli ya basi', 'recorded_by' => $admin->id]);
        Expense::factory()->for($visiga)->create(['amount' => 120000, 'description' => 'Chakula', 'recorded_by' => $admin->id]);
        Expense::factory()->for($safari)->create(['amount' => 80000, 'description' => 'Malipo ya awali ya malazi', 'recorded_by' => $admin->id]);
    }

    /**
     * @param  list<int>  $amounts
     */
    private function pay(Participant $participant, Admin $admin, array $amounts): void
    {
        foreach ($amounts as $amount) {
            Payment::factory()->for($participant)->create(['amount' => $amount, 'recorded_by' => $admin->id]);
        }
    }
}
