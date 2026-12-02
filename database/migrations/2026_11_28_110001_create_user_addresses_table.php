<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('user_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('label', 50)->nullable();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('phone_code', 20)->nullable();
            $table->string('phone', 30);
            $table->string('address_line_1');
            $table->string('address_line_2')->nullable();
            $table->string('city', 100);
            $table->unsignedMediumInteger('country_id');
            $table->unsignedMediumInteger('state_id')->nullable();
            $table->foreign('country_id')->references('id')->on('countries')->restrictOnDelete();
            $table->foreign('state_id')->references('id')->on('states')->restrictOnDelete();
            $table->string('postal_code', 30);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'is_default']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('user_addresses');
    }
};
