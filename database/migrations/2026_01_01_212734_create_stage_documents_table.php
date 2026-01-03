<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stage_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_stage_id')->constrained()->onDelete('cascade');
            $table->foreignId('document_id')->constrained()->onDelete('cascade');
            $table->boolean('is_required')->default(true);
            $table->integer('document_order')->default(0);
            $table->json('document_config')->nullable()->comment('Specific config for this stage');
            
            // Audit fields as per BaseModel
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('createdon')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('modifiedon')->default(DB::raw('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'));
            
            $table->unique(['company_stage_id', 'document_id']);
            $table->index(['company_stage_id', 'is_required']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stage_documents');
    }
};