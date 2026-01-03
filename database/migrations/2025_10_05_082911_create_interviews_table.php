<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->onDelete('cascade');
            $table->foreignId('stage_id')->nullable()->constrained('company_stages')->nullOnDelete();
            $table->foreignId('interviewer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('scheduled_by')->constrained('users')->onDelete('cascade');
            $table->string('interview_round');
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('scheduled_at');
            $table->integer('duration_minutes')->default(30);
            $table->enum('interview_type', ['onsite', 'video', 'phone'])->default('video');
            $table->string('meeting_link')->nullable();
            $table->string('location')->nullable();
            $table->enum('status', ['scheduled', 'completed', 'cancelled', 'no_show', 'rescheduled'])->default('scheduled');
            $table->text('notes')->nullable();
            $table->json('feedback')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->decimal('rating', 3, 1)->nullable();
            $table->boolean('recommended_for_next_round')->nullable();
            $table->json('evaluation_criteria')->nullable();
            $table->json('interview_metadata')->nullable();
            
            // Audit fields as per BaseModel
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('createdon')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('modifiedon')->default(DB::raw('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'));
            
            $table->index('status');
            $table->index('scheduled_at');
            $table->index(['interviewer_id', 'status']);
            $table->index(['job_application_id', 'stage_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interviews');
    }
};