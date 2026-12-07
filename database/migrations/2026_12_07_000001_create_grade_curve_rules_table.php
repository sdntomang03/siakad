<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_curve_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->decimal('nilai_batas_bawah', 5, 2);
            $table->decimal('nilai_batas_atas', 5, 2);
            $table->decimal('target_bawah', 5, 2);
            $table->decimal('target_atas', 5, 2);
            $table->timestamps();

            $table->unique(
                ['academic_year_id', 'classroom_id', 'subject_id'],
                'grade_curve_rules_year_class_subject_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_curve_rules');
    }
};
