<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aspek_konseli_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->nullable()->default(2)->constrained()->nullOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();

            $table->json('jawaban_pribadi')->nullable();
            $table->json('jawaban_sosial')->nullable();
            $table->json('jawaban_belajar')->nullable();
            $table->json('jawaban_karier')->nullable();
            $table->json('jawaban_karakter')->nullable();
            $table->json('jawaban_tahsin_tahfidz')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aspek_konseli_responses');
    }
};
