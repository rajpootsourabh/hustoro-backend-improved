<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();
            $table->string('phone');
            $table->string('current_designation')->nullable();
            $table->decimal('total_experience', 4, 1)->nullable();
            $table->decimal('current_ctc', 10, 2)->nullable();
            $table->decimal('expected_ctc', 10, 2)->nullable();
            $table->integer('notice_period')->nullable();
            $table->string('current_company')->nullable();
            $table->string('country')->nullable();
            $table->string('location')->nullable();
            $table->string('education')->nullable();
            $table->string('profile_pic')->nullable();
            $table->string('resume')->nullable();
            $table->json('additional_info')->nullable();
            $table->json('social_profiles')->nullable();
            $table->enum('status', ['new', 'contacted', 'shortlisted', 'interview', 'offer', 'hired', 'rejected', 'on_hold'])->default('new');
            // 🔹 Assigned employee
            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('employees')
                ->nullOnDelete();

            // Audit fields as per BaseModel
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('createdon')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('modifiedon')->default(DB::raw('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'));

            $table->index('status');
            $table->index(['company_id', 'status']);
            $table->index('email');
            $table->index('createdon');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidates');
    }
};
