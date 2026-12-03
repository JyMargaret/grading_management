<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('course_enrollments')) {
            Schema::create('course_enrollments', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('assignment_id');
                $table->integer('student_id');
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['assignment_id', 'student_id'], 'uq_course_enrollment');
                $table->foreign('assignment_id', 'fk_ce_assignment')
                    ->references('id')->on('course_assignments')->cascadeOnDelete();
                $table->foreign('student_id', 'fk_ce_student')
                    ->references('id')->on('students')->cascadeOnDelete();
            });
        }

        if (!Schema::hasColumn('grades', 'is_reopened')) {
            Schema::table('grades', function (Blueprint $table) {
                $table->tinyInteger('is_reopened')->default(0)->after('status');
            });
        }

        if (!Schema::hasTable('grade_edit_requests')) {
            Schema::create('grade_edit_requests', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('grade_id');
                $table->integer('faculty_id');
                $table->text('reason');
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->integer('reviewed_by')->nullable();
                $table->string('review_note', 255)->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('grade_id', 'fk_ger_grade')
                    ->references('id')->on('grades')->cascadeOnDelete();
                $table->foreign('faculty_id', 'fk_ger_faculty')
                    ->references('id')->on('users')->cascadeOnDelete();
            });
        }

        // Backfill enrollments from existing grade records
        DB::statement('
            INSERT IGNORE INTO course_enrollments (assignment_id, student_id)
            SELECT ca.id, g.student_id
            FROM grades g
            JOIN course_assignments ca
              ON ca.faculty_id = g.faculty_id
             AND ca.subject_code = g.subject_code
             AND ca.period_id = g.period_id
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_edit_requests');
        if (Schema::hasColumn('grades', 'is_reopened')) {
            Schema::table('grades', function (Blueprint $table) {
                $table->dropColumn('is_reopened');
            });
        }
        Schema::dropIfExists('course_enrollments');
    }
};
