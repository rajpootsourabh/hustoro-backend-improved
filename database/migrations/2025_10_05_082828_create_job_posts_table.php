<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('job_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('posted_by')->constrained('users')->onDelete('cascade');
            $table->string('job_title');
            $table->string('job_code');
            $table->string('job_location');
            $table->enum('job_workplace', ['onsite', 'hybrid', 'remote']);
            $table->string('office_location')->nullable();
            $table->text('description')->nullable();
            $table->string('department')->nullable();
            $table->string('job_function')->nullable();
            $table->string('employment_type')->nullable();
            $table->string('experience_required')->nullable();
            $table->string('education_required')->nullable();
            $table->text('requirements')->nullable();
            $table->text('benefits')->nullable();
            $table->string('keywords')->nullable();
            $table->decimal('min_salary', 10, 2)->nullable();
            $table->decimal('max_salary', 10, 2)->nullable();
            $table->string('currency')->default('USD');
            $table->boolean('show_on_career_page')->default(true);
            $table->enum('status', ['draft', 'published', 'closed', 'archived'])->default('draft');
            $table->timestamp('published_at')->nullable();
            // Audit fields
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('createdon')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('modifiedon')->default(DB::raw('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'));

            $table->unique(['job_code', 'company_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('job_posts');
    }
};
