<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Members become accounts: they log in with their phone number. The default
 * password is the first name in capitals and must be changed on first login.
 * Event passwords and private edit links are replaced by member login.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('email')->nullable()->unique()->after('phone_number');
            $table->string('password')->nullable()->after('email');
            $table->boolean('must_change_password')->default(true)->after('password');
            $table->timestamp('last_login_at')->nullable()->after('must_change_password');
            $table->rememberToken();
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->foreignId('member_id')->nullable()->after('admin_id')->constrained()->nullOnDelete();
        });

        DB::table('members')->orderBy('id')->each(function (object $member) {
            DB::table('members')->where('id', $member->id)->update([
                'password' => Hash::make(self::defaultPassword($member->full_name)),
                'must_change_password' => true,
            ]);
        });

        Schema::dropIfExists('participant_edit_tokens');

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('access_password_hash');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('This migration cannot be reversed. Restore a database backup instead.');
    }

    private static function defaultPassword(string $fullName): string
    {
        return mb_strtoupper(strtok(trim($fullName), ' ') ?: $fullName);
    }
};
