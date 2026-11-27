<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_facilities', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name_ar', 200);
            $table->string('name_en', 200);
            $table->string('facility_type', 40);
            $table->string('ownership_type', 40)->default('GOVERNMENT');
            $table->foreignId('locality_id')
                ->constrained('localities')
                ->restrictOnDelete();
            $table->string('address_ar', 300)->nullable();
            $table->string('address_en', 300)->nullable();
            $table->string('public_phone', 40)->nullable();
            $table->string('internal_phone', 40)->nullable();
            $table->string('internal_email', 190)->nullable();
            $table->string('operational_status', 30)->default('ACTIVE');
            $table->boolean('is_emergency_24_7')->default(false);
            $table->unsignedInteger('total_beds')->default(0);
            $table->unsignedInteger('icu_beds')->default(0);
            $table->string('publication_status', 30)->default('DRAFT')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->string('archive_reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_user_id')
                ->nullable()
                ->constrained('user_accounts')
                ->nullOnDelete();
            $table->foreignId('updated_by_user_id')
                ->nullable()
                ->constrained('user_accounts')
                ->nullOnDelete();
            $table->foreignId('archived_by_user_id')
                ->nullable()
                ->constrained('user_accounts')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['locality_id', 'publication_status'], 'idx_facilities_locality_pub');
            $table->index(['facility_type', 'operational_status'], 'idx_facilities_type_status');
        });

        DB::statement(
            "ALTER TABLE health_facilities ADD CONSTRAINT chk_facilities_type CHECK (facility_type IN ('TEACHING_HOSPITAL', 'GENERAL_HOSPITAL', 'SPECIALTY_HOSPITAL', 'RURAL_HOSPITAL', 'HEALTH_CENTER', 'PRIMARY_CARE_UNIT'))"
        );
        DB::statement(
            "ALTER TABLE health_facilities ADD CONSTRAINT chk_facilities_ownership CHECK (ownership_type IN ('GOVERNMENT', 'MILITARY_POLICE', 'NGO', 'PRIVATE'))"
        );
        DB::statement(
            "ALTER TABLE health_facilities ADD CONSTRAINT chk_facilities_operational_status CHECK (operational_status IN ('ACTIVE', 'PARTIAL', 'SUSPENDED', 'CLOSED'))"
        );
        DB::statement(
            "ALTER TABLE health_facilities ADD CONSTRAINT chk_facilities_publication_status CHECK (publication_status IN ('DRAFT', 'PUBLISHED', 'ARCHIVED'))"
        );
        DB::statement(
            'ALTER TABLE health_facilities ADD CONSTRAINT chk_facilities_icu_beds CHECK (icu_beds <= total_beds)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('health_facilities');
    }
};
