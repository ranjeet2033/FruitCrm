<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('report_key', 80);
            $table->boolean('is_favourite')->default(false);
            $table->json('saved_filters')->nullable();
            $table->string('schedule_channel', 20)->nullable(); // email | whatsapp
            $table->string('schedule_cron', 40)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'user_id', 'report_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_preferences');
    }
};
