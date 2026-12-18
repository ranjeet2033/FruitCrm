<?php

use App\Enums\PattiBasis;
use App\Enums\PattiStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adjustment_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->string('type', 20); // rate | weight
            $table->string('mode', 30); // fixed_per_kg | fixed_per_crate | percent | manual
            $table->decimal('value', 12, 3)->default(0);
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->integer('priority')->default(10);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'is_active', 'type']);
        });

        Schema::create('sale_line_supplier_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sale_line_id')->unique()->constrained('sale_lines')->cascadeOnDelete();
            $table->decimal('actual_qty', 12, 3)->default(0);
            $table->decimal('actual_weight', 12, 3)->default(0);
            $table->decimal('actual_rate', 12, 2)->default(0);
            $table->decimal('actual_amount', 14, 2)->default(0);
            $table->decimal('supplier_weight', 12, 3)->default(0);
            $table->decimal('supplier_rate', 12, 2)->default(0);
            $table->decimal('supplier_amount', 14, 2)->default(0);
            $table->foreignId('weight_rule_id')->nullable()->constrained('adjustment_rules')->nullOnDelete();
            $table->foreignId('rate_rule_id')->nullable()->constrained('adjustment_rules')->nullOnDelete();
            $table->boolean('is_manual_override')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pattis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('financial_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('patti_no', 60);
            $table->date('patti_date');
            $table->foreignId('supplier_id')->constrained('parties')->restrictOnDelete();
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->string('basis', 20)->default(PattiBasis::LOT->value);
            $table->decimal('actual_gross_amount', 14, 2)->default(0);
            $table->decimal('gross_amount', 14, 2)->default(0);
            $table->decimal('adjustment_margin', 14, 2)->default(0);
            $table->decimal('total_commission', 14, 2)->default(0);
            $table->decimal('total_charges', 14, 2)->default(0);
            $table->decimal('advance_adjusted', 14, 2)->default(0);
            $table->decimal('other_deductions', 14, 2)->default(0);
            $table->decimal('net_payable', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->string('status', 25)->default(PattiStatus::DRAFT->value);
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('parent_patti_id')->nullable()->constrained('pattis')->nullOnDelete();
            $table->boolean('needs_revision')->default(false);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('finalised_at')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'patti_no', 'version']);
            $table->index(['company_id', 'supplier_id', 'patti_date']);
            $table->index(['company_id', 'status']);
        });

        Schema::create('patti_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('patti_id')->constrained('pattis')->cascadeOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained('lots')->nullOnDelete();
            $table->foreignId('sale_line_id')->nullable()->constrained('sale_lines')->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->decimal('qty', 12, 3)->default(0);
            $table->decimal('weight', 12, 3)->default(0);
            $table->decimal('rate', 12, 2)->default(0);
            $table->decimal('amount', 14, 2)->default(0);
            $table->decimal('actual_amount', 14, 2)->default(0);
            $table->string('description', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['patti_id', 'lot_id']);
            $table->index('sale_line_id');
        });

        Schema::create('patti_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('patti_id')->constrained('pattis')->cascadeOnDelete();
            $table->foreignId('charge_id')->nullable()->constrained('charge_masters')->nullOnDelete();
            $table->string('name', 120);
            $table->string('basis', 30);
            $table->decimal('qty', 12, 3)->default(0);
            $table->decimal('rate', 12, 2)->default(0);
            $table->decimal('amount', 14, 2)->default(0);
            $table->boolean('is_commission')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('patti_id');
        });

        Schema::create('patti_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('patti_id')->constrained('pattis')->cascadeOnDelete();
            $table->date('date');
            $table->string('mode', 25);
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('ref_no', 100)->nullable();
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->string('remarks', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('patti_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patti_payments');
        Schema::dropIfExists('patti_charges');
        Schema::dropIfExists('patti_lines');
        Schema::dropIfExists('pattis');
        Schema::dropIfExists('sale_line_supplier_views');
        Schema::dropIfExists('adjustment_rules');
    }
};
