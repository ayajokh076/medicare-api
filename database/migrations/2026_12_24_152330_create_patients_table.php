<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();

            $table->string('first_name');
            $table->string('last_name');

            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['Homme', 'Femme'])->nullable();

            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable()->unique();

            $table->text('address')->nullable();
            $table->string('blood_group', 5)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
