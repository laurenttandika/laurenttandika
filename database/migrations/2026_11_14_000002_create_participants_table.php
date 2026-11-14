<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('registration_reference', 20)->unique();
            $table->string('full_name', 150);
            $table->string('phone_number', 20)->unique();
            $table->boolean('public_display_consent')->default(false);
            $table->timestamp('consent_recorded_at')->nullable();
            $table->timestamp('registered_at')->index();
            $table->timestamps();

            $table->index('full_name');
        });

        Schema::create('identity_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('storage_disk', 50);
            $table->string('storage_path');
            $table->string('original_filename');
            $table->string('mime_type', 100);
            $table->unsignedInteger('file_size');
            $table->timestamp('uploaded_at');
            $table->timestamps();
        });

        Schema::create('contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('required_amount');
            $table->timestamps();
        });

        Schema::create('participant_edit_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['participant_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participant_edit_tokens');
        Schema::dropIfExists('contributions');
        Schema::dropIfExists('identity_documents');
        Schema::dropIfExists('participants');
    }
};
