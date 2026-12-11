<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('grade_exams')) {
            Schema::create('grade_exams', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('grade_id');
                $table->char('term', 2);
                $table->string('exam_name', 100)->nullable();
                $table->decimal('score', 7, 2)->nullable();
                $table->decimal('total', 7, 2)->nullable();

                $table->foreign('grade_id', 'fk_ge_grade')
                    ->references('id')->on('grades')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_exams');
    }
};
