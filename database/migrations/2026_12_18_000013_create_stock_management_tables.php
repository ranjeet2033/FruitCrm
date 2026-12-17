<?php

use App\Enums\ApprovalStatus;
use App\Enums\StockTransferStatus;
use App\Enums\StockTransferType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lots', function (Blueprint $table) {
            $table->string('grade_label', 20)->nullable()->after('grade_id');
            $table->string('box_size', 40)->nullable()->after('grade_label');
            $table->string('ripening_stage', 25)->nullable()->after('box_size');
            $table->date('best_before_date')->nullable()->after('ripening_stage');
        });

        Schema::create('stock_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('financial_year_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained('lots')->nullOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('qty_in', 12, 3)->default(0);
            $table->decimal('qty_out', 12, 3)->default(0);
            $table->decimal('weight_in', 12, 3)->default(0);
            $table->decimal('weight_out', 12, 3)->default(0);
            $table->decimal('value', 14, 2)->default(0);
            $table->string('movement_type', 40);
            $table->string('ref_type')->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->boolean('is_reversed')->default(false);
            $table->foreignId('reversed_of_id')->nullable()->constrained('stock_ledger')->nullOnDelete();
            $table->string('remarks', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'date']);
            $table->index(['company_id', 'lot_id']);
            $table->index(['company_id', 'store_id', 'item_id']);
            $table->index(['ref_type', 'ref_id']);
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('financial_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('transfer_no', 60);
            $table->date('date');
            $table->string('transfer_type', 30)->default(StockTransferType::STORE_TO_STORE->value);
            $table->foreignId('from_store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->foreignId('to_store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->string('destination_mandi', 160)->nullable();
            $table->string('vehicle_no', 40)->nullable();
            $table->foreignId('lot_id')->constrained('lots')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('qty', 12, 3)->default(0);
            $table->decimal('weight', 12, 3)->default(0);
            $table->string('status', 30)->default(StockTransferStatus::TRANSFERRED->value);
            $table->date('proceeds_date')->nullable();
            $table->decimal('proceeds_qty_sold', 12, 3)->default(0);
            $table->decimal('proceeds_weight_sold', 12, 3)->default(0);
            $table->decimal('proceeds_gross_amount', 14, 2)->default(0);
            $table->decimal('proceeds_expenses', 14, 2)->default(0);
            $table->decimal('proceeds_net_amount', 14, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'transfer_no']);
            $table->index(['company_id', 'date']);
            $table->index(['company_id', 'status']);
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('financial_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('adjustment_no', 60);
            $table->date('date');
            $table->foreignId('lot_id')->constrained('lots')->restrictOnDelete();
            $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->string('adjustment_type', 40);
            $table->decimal('qty', 12, 3)->default(0);
            $table->decimal('weight', 12, 3)->default(0);
            $table->decimal('value', 14, 2)->default(0);
            $table->string('reason', 255);
            $table->boolean('requires_approval')->default(false);
            $table->string('approval_status', 30)->default(ApprovalStatus::APPROVED->value);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'adjustment_no']);
            $table->index(['company_id', 'date']);
            $table->index(['company_id', 'approval_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('stock_ledger');

        Schema::table('lots', function (Blueprint $table) {
            $table->dropColumn(['grade_label', 'box_size', 'ripening_stage', 'best_before_date']);
        });
    }
};
