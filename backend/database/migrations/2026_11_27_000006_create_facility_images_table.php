<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_images', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('facility_id')
                ->constrained('health_facilities')
                ->cascadeOnDelete();
            $table->string('visibility', 20)->default('PRIVATE');
            $table->string('image_type', 40)->default('EXTERIOR');
            $table->string('caption_ar', 255)->nullable();
            $table->string('caption_en', 255)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->string('storage_disk', 30)->default('facility_images');
            $table->string('storage_path', 255)->unique();
            $table->string('original_filename', 255);
            $table->string('mime_type', 64);
            $table->unsignedBigInteger('file_size_bytes');
            $table->unsignedInteger('width_px')->nullable();
            $table->unsignedInteger('height_px')->nullable();
            $table->char('sha256_checksum', 64);
            $table->foreignId('uploaded_by_user_id')
                ->nullable()
                ->constrained('user_accounts')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['facility_id', 'visibility', 'is_primary'], 'idx_facility_images_vis_primary');
        });

        DB::statement(
            "ALTER TABLE facility_images ADD CONSTRAINT chk_facility_images_visibility CHECK (visibility IN ('PUBLIC', 'PRIVATE'))"
        );
        DB::statement(
            "ALTER TABLE facility_images ADD CONSTRAINT chk_facility_images_type CHECK (image_type IN ('EXTERIOR', 'DEPARTMENT', 'EQUIPMENT', 'DAMAGE_ASSESSMENT', 'DOCUMENTATION', 'OTHER'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_images');
    }
};
