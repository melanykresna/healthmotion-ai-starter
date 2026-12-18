<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('posture_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('posture_label', 50);
            $table->decimal('confidence', 6, 4)->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->json('features')->nullable();
            $table->string('method', 40)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posture_sessions');
    }
};
