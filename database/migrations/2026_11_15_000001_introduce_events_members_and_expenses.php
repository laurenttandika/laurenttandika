<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Turns the single-trip system into a multi-event system:
 *  - members: a person, reused across events (phone optional, never public)
 *  - events: each with its own contribution mode, password and settings
 *  - participants: a member's place in one event (expected amount = fixed
 *    amount or pledge/ahadi; null for voluntary events)
 *  - expenses: matumizi per event
 *
 * Existing participants are moved into a "Safari Morogoro" event.
 */
return new class extends Migration
{
    private const MOVED_SETTINGS = [
        'contribution_amount', 'registration_open', 'participant_editing_enabled',
        'public_contributions_visible', 'trip_date', 'retention_deadline',
        'participant_password_hash', 'privacy_notice',
    ];

    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('full_name', 150)->index();
            $table->string('phone_number', 20)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('slug', 120)->unique();
            $table->string('name', 150);
            $table->string('description', 500)->nullable();
            $table->date('event_date')->nullable();
            $table->string('contribution_mode', 20);
            $table->unsignedInteger('default_amount')->nullable();
            $table->unsignedInteger('target_amount')->nullable();
            $table->boolean('is_published')->default(true);
            $table->boolean('self_registration')->default(false);
            $table->boolean('requires_id')->default(false);
            $table->boolean('registration_open')->default(true);
            $table->boolean('editing_enabled')->default(true);
            $table->boolean('public_list')->default(true);
            $table->boolean('show_expenses')->default(true);
            $table->string('access_password_hash')->nullable();
            $table->text('privacy_notice')->nullable();
            $table->date('retention_deadline')->nullable();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount');
            $table->date('spent_on');
            $table->string('description', 200);
            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('admins')->restrictOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('admins')->restrictOnDelete();
            $table->string('reversal_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['event_id', 'reversed_at']);
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->after('uuid')->constrained()->restrictOnDelete();
            $table->foreignId('member_id')->nullable()->after('event_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('expected_amount')->nullable()->after('registration_reference');
            $table->foreignId('registered_by')->nullable()->constrained('admins')->nullOnDelete();
        });

        $this->moveExistingParticipants();

        Schema::table('participants', function (Blueprint $table) {
            $table->dropUnique(['phone_number']);
            $table->dropIndex(['full_name']);
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn(['full_name', 'phone_number']);
            $table->unique(['event_id', 'member_id']);
        });

        Schema::dropIfExists('contributions');

        DB::table('settings')->whereIn('key', self::MOVED_SETTINGS)->delete();
    }

    public function down(): void
    {
        throw new RuntimeException('This migration cannot be reversed. Restore a database backup instead.');
    }

    private function moveExistingParticipants(): void
    {
        $settings = DB::table('settings')->pluck('value', 'key');
        $participants = DB::table('participants')->get();

        if ($participants->isEmpty() && empty($settings['participant_password_hash'])) {
            return;
        }

        $now = now();
        $bool = fn (string $key) => ($settings[$key] ?? '1') === '1';

        $eventId = DB::table('events')->insertGetId([
            'uuid' => (string) Str::uuid7(),
            'slug' => 'safari-morogoro',
            'name' => 'Safari ya Morogoro',
            'description' => 'Safari ya Uinjilishaji kwa Njia ya Uimbaji',
            'event_date' => $settings['trip_date'] ?? null,
            'contribution_mode' => 'fixed',
            'default_amount' => (int) ($settings['contribution_amount'] ?? 40000),
            'is_published' => $bool('public_contributions_visible'),
            'self_registration' => true,
            'requires_id' => true,
            'registration_open' => $bool('registration_open'),
            'editing_enabled' => $bool('participant_editing_enabled'),
            'public_list' => true,
            'show_expenses' => true,
            'access_password_hash' => $settings['participant_password_hash'] ?? null,
            'privacy_notice' => $settings['privacy_notice'] ?? null,
            'retention_deadline' => $settings['retention_deadline'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($participants as $participant) {
            $memberId = DB::table('members')->insertGetId([
                'uuid' => (string) Str::uuid7(),
                'full_name' => $participant->full_name,
                'phone_number' => $participant->phone_number,
                'created_at' => $participant->created_at,
                'updated_at' => $now,
            ]);

            DB::table('participants')->where('id', $participant->id)->update([
                'event_id' => $eventId,
                'member_id' => $memberId,
                'expected_amount' => DB::table('contributions')->where('participant_id', $participant->id)->value('required_amount') ?? 40000,
            ]);
        }
    }
};
