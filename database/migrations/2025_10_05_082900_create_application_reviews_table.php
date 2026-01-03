<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->onDelete('cascade');
            $table->foreignId('reviewed_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('stage_id')->nullable()->constrained('company_stages')->nullOnDelete();
            $table->enum('review_status', ['pending', 'approved', 'rejected', 'hold'])->default('pending');
            $table->tinyInteger('overall_rating')->nullable();
            $table->json('skill_ratings')->nullable();
            $table->text('strengths')->nullable();
            $table->text('weaknesses')->nullable();
            $table->text('recommendation')->nullable();
            $table->boolean('is_hire_recommended')->default(false);
            $table->enum('recommended_action', ['move_next_round', 'offer', 'reject', 'additional_interview'])->nullable();
            $table->json('evaluation_criteria')->nullable();
            $table->timestamp('reviewed_at')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->json('review_metadata')->nullable();
            
            // Audit fields as per BaseModel
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('createdon')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('modifiedon')->default(DB::raw('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'));
            
            // Use a custom name for the unique constraint (max 64 chars)
            $table->unique(['job_application_id', 'reviewed_by', 'stage_id'], 'app_reviews_unique');
            
            $table->index('review_status');
            $table->index('overall_rating');
            $table->index('is_hire_recommended');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_reviews');
    }
};