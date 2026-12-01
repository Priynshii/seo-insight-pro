<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->date('metric_date');
            $table->unsignedBigInteger('clicks');
            $table->unsignedBigInteger('impressions');
            $table->decimal('ctr', 8, 6); // 0 se 1 ke beech (0.05 = 5%)
            $table->decimal('average_position', 10, 4);

            $table->unique(['website_id', 'metric_date']);
        });

        DB::statement('ALTER TABLE daily_metrics ADD CONSTRAINT daily_metrics_values_check CHECK (clicks >= 0 AND impressions >= 0 AND ctr >= 0 AND ctr <= 1 AND average_position >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_metrics');
    }
};
