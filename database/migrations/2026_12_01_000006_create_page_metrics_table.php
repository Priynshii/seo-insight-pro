<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->date('metric_date');
            $table->text('page_url');
            // Lambe text par unique index ke liye PostgreSQL khud hash banata hai
            $table->char('page_url_hash', 32)->storedAs('md5(page_url)');
            $table->unsignedBigInteger('clicks');
            $table->unsignedBigInteger('impressions');
            $table->decimal('ctr', 8, 6); // 0 se 1 ke beech (0.05 = 5%)
            $table->decimal('average_position', 10, 4);

            $table->unique(['website_id', 'metric_date', 'page_url_hash']);
        });

        DB::statement('ALTER TABLE page_metrics ADD CONSTRAINT page_metrics_values_check CHECK (clicks >= 0 AND impressions >= 0 AND ctr >= 0 AND ctr <= 1 AND average_position >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('page_metrics');
    }
};
