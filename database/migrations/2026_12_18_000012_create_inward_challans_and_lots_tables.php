<?php

use App\Enums\ChallanStatus;
use App\Enums\FreightPaidBy;
use App\Enums\LotStatus;
use App\Enums\PurchaseMode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('financial_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('challan_no', 60);
            $table->date('date');
            $table->time('time')->nullable();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->string('driver_name', 120)->nullable();
            $table->string('driver_mobile', 20)->nullable();
            $table->string('source_place', 160)->nullable();
            $table->foreignId('transporter_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('freight_amount', 14, 2)->default(0);
            $table->string('freight_paid_by', 30)->default(FreightPaidBy::TO_PAY->value);
            $table->decimal('freight_paid_cash', 14, 2)->default(0);
            $table->decimal('total_crates', 12, 3)->default(0);
            $table->decimal('total_net_weight', 12, 3)->default(0);
            $table->string('status', 30)->default(ChallanStatus::DRAFT->value);
            $table->text('remarks')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'challan_no']);
            $table->index(['company_id', 'date']);
            $table->index(['company_id', 'status']);
            $table->index('vehicle_id');
        });

        Schema::create('challan_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('challan_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('line_no')->default(1);
            $table->foreignId('supplier_id')->constrained('parties')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('grade_id')->nullable()->constrained('item_grades')->nullOnDelete();
            $table->foreignId('packing_id')->nullable()->constrained('item_packings')->nullOnDelete();
            $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->string('purchase_mode', 30)->default(PurchaseMode::COMMISSION->value);
            $table->decimal('qty_units', 12, 3)->default(0);
            $table->decimal('gross_weight', 12, 3)->default(0);
            $table->decimal('tare_per_unit', 12, 3)->default(0);
            $table->decimal('tare_weight', 12, 3)->default(0);
            $table->decimal('net_weight', 12, 3)->default(0);
            $table->decimal('rate', 12, 2)->default(0);
            $table->decimal('amount', 14, 2)->default(0);
            $table->decimal('advance_given', 14, 2)->default(0);
            $table->string('remarks', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['challan_id', 'line_no']);
            $table->index(['company_id', 'supplier_id']);
            $table->index(['company_id', 'item_id']);
        });

        Schema::create('challan_crate_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('challan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('crate_type_id')->constrained('crate_types')->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->decimal('qty_received', 12, 3)->default(0);
            $table->string('remarks', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('challan_id');
        });

        Schema::create('challan_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('challan_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->string('caption', 160)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('challan_id');
        });

        Schema::create('lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('financial_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('lot_no', 60);
            $table->foreignId('challan_id')->constrained('challans')->cascadeOnDelete();
            $table->foreignId('challan_line_id')->constrained('challan_lines')->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained('parties')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('grade_id')->nullable()->constrained('item_grades')->nullOnDelete();
            $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->decimal('in_qty', 12, 3)->default(0);
            $table->decimal('in_weight', 12, 3)->default(0);
            $table->decimal('sold_qty', 12, 3)->default(0);
            $table->decimal('sold_weight', 12, 3)->default(0);
            $table->decimal('wastage_qty', 12, 3)->default(0);
            $table->decimal('wastage_weight', 12, 3)->default(0);
            $table->decimal('balance_qty', 12, 3)->default(0);
            $table->decimal('balance_weight', 12, 3)->default(0);
            $table->string('purchase_mode', 30)->default(PurchaseMode::COMMISSION->value);
            $table->decimal('cost_rate', 12, 2)->default(0);
            $table->decimal('cost_amount', 14, 2)->default(0);
            $table->string('status', 30)->default(LotStatus::OPEN->value);
            $table->date('lot_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'lot_no']);
            $table->index(['company_id', 'lot_date']);
            $table->index(['company_id', 'status']);
            $table->index(['supplier_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lots');
        Schema::dropIfExists('challan_photos');
        Schema::dropIfExists('challan_crate_entries');
        Schema::dropIfExists('challan_lines');
        Schema::dropIfExists('challans');
    }
};
