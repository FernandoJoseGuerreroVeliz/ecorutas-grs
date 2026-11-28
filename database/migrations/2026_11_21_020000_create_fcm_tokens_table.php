<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('fcm_tokens')) {
            Schema::create('fcm_tokens', function (Blueprint $table) {
                $table->id();
                $table->string('token', 255)->unique();
                $table->string('user_type', 30)->default('ciudadano');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->foreignId('zona_id')->nullable()->constrained('zonas')->nullOnDelete();
                $table->string('device_id', 120)->nullable();
                $table->string('device_platform', 20)->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->index(['zona_id', 'activo']);
                $table->index(['user_type', 'user_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fcm_tokens');
    }
};
