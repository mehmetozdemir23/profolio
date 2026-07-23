<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('grade_id')->constrained();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('subject');
            $table->timestamps();

            $table->index('user_id');
            $table->index('grade_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
