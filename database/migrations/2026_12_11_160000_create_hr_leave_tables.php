<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable()->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('ranks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->default('non_officer'); // officer | non_officer
            $table->unsignedInteger('annual_leave_days')->default(30); // 45 | 30 | 20
            $table->unsignedInteger('extra_days')->default(0); // إضافة وقت حسب نوع الرتبة
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('self_number')->unique()->index(); // الرقم الذاتي
            $table->string('name');
            $table->string('residence'); // مكان الإقامة
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('rank_id')->constrained('ranks')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('job_title'); // المسمى الوظيفي
            $table->string('work_nature')->default('administrative'); // administrative | shifts | guard | remote_service
            $table->date('hire_date')->nullable();
            $table->string('phone')->nullable();
            $table->decimal('compensatory_balance', 8, 2)->default(0); // رصيد الأيام التعويضية / المجمعة
            $table->boolean('has_used_hajj_leave')->default(false); // الحج 30 يوم مرة واحدة طوال الخدمة
            $table->unsignedInteger('long_term_used_days')->default(0); // الإجازة طويلة الأمد (سقف 365 يوم)
            $table->boolean('needs_status_review')->default(false); // محال لدراسة وضعه (>150 يوم مرضي)
            $table->text('status_review_note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('employee_leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->unsignedInteger('year');
            $table->unsignedInteger('allocated_days')->default(0);
            $table->unsignedInteger('used_days')->default(0);
            $table->date('expires_at'); // حد أقصى 5 سنوات للترحيل
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'year']);
        });

        Schema::create('official_holidays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_recurring')->default(false);
            $table->timestamps();
        });

        Schema::create('leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('leave_type'); // annual, commander_grant, incentive, marriage, hajj, minister_extra, medical, compensatory, long_term, emergency
            $table->date('start_date');
            $table->date('end_date');
            $table->date('return_date');
            $table->unsignedInteger('requested_days');
            $table->unsignedInteger('counted_days');
            $table->string('rest_location'); // مكان الاستراحة لسهولة الاستدعاء
            $table->string('status')->default('approved'); // approved, pending, rejected, cancelled
            $table->boolean('minister_approved')->default(false);
            $table->boolean('commander_approved')->default(false);
            $table->string('medical_committee_ref')->nullable();
            $table->unsignedTinyInteger('wife_number')->nullable();
            $table->string('year_end_action')->nullable(); // truncate, rejoin, deduct_next_year
            $table->json('deduction_breakdown')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('holiday_work_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('work_date');
            $table->foreignId('official_holiday_id')->nullable()->constrained('official_holidays')->nullOnDelete();
            $table->decimal('days_earned', 5, 2)->default(1);
            $table->string('reason');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holiday_work_logs');
        Schema::dropIfExists('leaves');
        Schema::dropIfExists('official_holidays');
        Schema::dropIfExists('employee_leave_balances');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('ranks');
        Schema::dropIfExists('branches');
    }
};
