<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('finished_at')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('message')->nullable();
            $table->jsonb('meta')->nullable();

            $table->index(['website_id', 'started_at']);
        });

        DB::statement("ALTER TABLE sync_logs ADD CONSTRAINT sync_logs_status_check CHECK (status IN ('pending', 'running', 'success', 'failed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_logs');
    }
};
