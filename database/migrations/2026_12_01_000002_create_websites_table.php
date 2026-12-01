<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('websites', function (Blueprint $table) {
            $table->id();
            // restrict: client delete karne se uski history galti se delete na ho
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('url', 2048);
            $table->string('data_source', 10);
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();

            $table->unique(['user_id', 'url']);
        });

        DB::statement("ALTER TABLE websites ADD CONSTRAINT websites_data_source_check CHECK (data_source IN ('gsc', 'demo'))");
        DB::statement("ALTER TABLE websites ADD CONSTRAINT websites_status_check CHECK (status IN ('active', 'inactive'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('websites');
    }
};
