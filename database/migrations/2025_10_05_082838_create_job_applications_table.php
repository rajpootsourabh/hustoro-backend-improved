<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->onDelete('cascade');
            $table->foreignId('job_post_id')->constrained()->onDelete('cascade');
            $table->foreignId('current_stage_id')->nullable()->constrained('company_stages')->nullOnDelete();
            $table->string('current_stage_name')->nullable()->comment('Denormalized for performance');
            $table->enum('status', ['active', 'withdrawn', 'rejected', 'on_hold'])->default('active');
            $table->string('source')->nullable();
            $table->timestamp('applied_at')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('shortlisted_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->json('application_metadata')->nullable();
            
            // Audit fields as per BaseModel
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('createdon')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('modifiedon')->default(DB::raw('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'));
            
            $table->unique(['candidate_id', 'job_post_id']);
            $table->index('status');
            $table->index(['job_post_id', 'status']);
            $table->index(['current_stage_id', 'status']);
            $table->index('applied_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');
    }
};