<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_connections', function (Blueprint $table) {
            $table->id();
            // Ek website ka ek hi connection
            $table->foreignId('website_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('property_uri', 2048);
            $table->string('auth_type', 20);
            $table->string('connection_status', 20)->default('pending');
            $table->timestampTz('last_verified_at')->nullable();
        });

        DB::statement("ALTER TABLE google_connections ADD CONSTRAINT google_connections_auth_type_check CHECK (auth_type IN ('oauth', 'service_account'))");
        DB::statement("ALTER TABLE google_connections ADD CONSTRAINT google_connections_status_check CHECK (connection_status IN ('pending', 'connected', 'failed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('google_connections');
    }
};
