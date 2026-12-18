<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_formats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('doc_type', 50);
            $table->string('preset_name', 80);
            $table->string('paper_size', 30)->default('80mm');
            $table->string('language', 20)->default('bilingual');
            $table->unsignedInteger('font_size')->default(12);
            $table->string('logo_position', 20)->default('left');
            $table->text('header_text')->nullable();
            $table->text('footer_text')->nullable();
            $table->unsignedInteger('copies_count')->default(1);
            $table->boolean('show_duplicate_watermark')->default(true);
            $table->json('visible_fields')->nullable();
            $table->boolean('is_default')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'doc_type', 'is_default']);
        });

        Schema::create('cheque_layouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->string('bank_name', 120);
            $table->decimal('width_mm', 8, 2)->default(203.00);
            $table->decimal('height_mm', 8, 2)->default(92.00);
            $table->decimal('date_x_mm', 8, 2)->default(152.00);
            $table->decimal('date_y_mm', 8, 2)->default(10.00);
            $table->decimal('payee_x_mm', 8, 2)->default(22.00);
            $table->decimal('payee_y_mm', 8, 2)->default(24.00);
            $table->decimal('words_x_mm', 8, 2)->default(28.00);
            $table->decimal('words_y_mm', 8, 2)->default(36.00);
            $table->decimal('amount_x_mm', 8, 2)->default(155.00);
            $table->decimal('amount_y_mm', 8, 2)->default(36.00);
            $table->boolean('is_ac_payee')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->unsignedInteger('print_count')->default(0)->after('is_auction');
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->unsignedInteger('print_count')->default(0)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn('print_count');
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn('print_count');
        });
        Schema::dropIfExists('cheque_layouts');
        Schema::dropIfExists('print_formats');
    }
};
