<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Simplified joining workflow:
 *  - events: configurable document requirement (none / ID image / other / both)
 *    replacing the single "requires_id" flag
 *  - participants: membership status (pending / approved / rejected) with the
 *    reviewing administrator; existing participants stay approved
 *  - identity_documents: one document per participant per type (id / other)
 *  - members: no forced password change; "uses_default_password" tracks shared
 *    default passwords and "verified_at" marks accounts whose holder is known
 *    to control their own password (needed for sensitive actions)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('document_requirement', 20)->default('none')->after('self_registration');
            $table->string('other_document_label', 150)->nullable()->after('document_requirement');
            $table->string('other_document_types', 50)->nullable()->after('other_document_label');
        });

        DB::table('events')->where('requires_id', true)->update(['document_requirement' => 'id']);

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('requires_id');
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->string('status', 20)->default('approved')->after('member_id');
            $table->timestamp('reviewed_at')->nullable()->after('status');
            $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('admins')->nullOnDelete();
            $table->string('rejection_reason', 500)->nullable()->after('reviewed_by');

            $table->index(['event_id', 'status']);
            $table->index('status');
        });

        Schema::table('identity_documents', function (Blueprint $table) {
            $table->string('type', 20)->default('id')->after('participant_id');
        });

        Schema::table('identity_documents', function (Blueprint $table) {
            $table->dropUnique(['participant_id']);
            $table->unique(['participant_id', 'type']);
        });

        Schema::table('members', function (Blueprint $table) {
            $table->renameColumn('must_change_password', 'uses_default_password');
        });

        Schema::table('members', function (Blueprint $table) {
            $table->timestamp('verified_at')->nullable()->after('uses_default_password');
        });

        // Members who already chose their own password under the previous
        // rules keep full access to their account.
        DB::table('members')->where('uses_default_password', false)->update(['verified_at' => now()]);
    }

    public function down(): void
    {
        throw new RuntimeException('This migration cannot be reversed. Restore a database backup instead.');
    }
};
