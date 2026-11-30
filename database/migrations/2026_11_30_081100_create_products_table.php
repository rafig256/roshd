<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            // ارتباطات
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->cascadeOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            // شناسه‌ها
            $table->string('slug')->unique();
            $table->string('code')->nullable()->index();

            // اطلاعات پایه
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('summary', 500);
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->string('website')->nullable();
            $table->string('demo_url')->nullable();

            // دسته‌بندی و بلوغ
            $table->string('category')->index();      // enum: software|hardware|lab|service|combined
            $table->string('stage')->index();         // enum: idea|research|design|prototype|mvp|beta|launched|scaling|mature
            $table->unsignedTinyInteger('trl_level')->nullable(); // 1..9
            $table->timestamp('stage_changed_at')->nullable();
            $table->date('launched_at')->nullable();

            // مشخصات نوع‌محور (JSON)
            $table->json('physical_specs')->nullable();
            $table->json('software_specs')->nullable();
            $table->json('lab_specs')->nullable();
            $table->json('tech_stack')->nullable();
            $table->json('tags')->nullable();

            // انتشار
            $table->string('status')->default('draft')->index(); // draft|pending_review|published|archived
            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();

            // رسانه و مستندات
            $table->json('gallery')->nullable();
            $table->json('documents')->nullable();
            $table->string('video_url')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // ایندکس‌های ترکیبی مفید
            $table->index(['organization_id', 'status']);
            $table->index(['category', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
