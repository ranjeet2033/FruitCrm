<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crate_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('financial_year_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->foreignId('party_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->string('party_type', 30)->default('customer');
            $table->foreignId('crate_type_id')->constrained('crate_types')->restrictOnDelete();
            $table->string('transaction_type', 40);
            $table->decimal('issued', 12, 3)->default(0);
            $table->decimal('received', 12, 3)->default(0);
            $table->decimal('unit_value', 12, 2)->default(0);
            $table->decimal('charge_amount', 14, 2)->default(0);
            $table->boolean('is_lost_charged')->default(false);
            $table->string('vehicle_no', 40)->nullable();
            $table->string('ref_type')->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->string('remarks', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'date']);
            $table->index(['company_id', 'party_id', 'crate_type_id']);
            $table->index(['ref_type', 'ref_id']);
        });

        Schema::create('crate_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('crate_type_id')->constrained('crate_types')->cascadeOnDelete();
            $table->decimal('total_own_qty', 12, 3)->default(0);
            $table->decimal('in_godown_qty', 12, 3)->default(0);
            $table->decimal('with_parties_qty', 12, 3)->default(0);
            $table->decimal('lost_damaged_qty', 12, 3)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'crate_type_id']);
        });

        Schema::create('crate_charge_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('crate_type_id')->nullable()->constrained('crate_types')->nullOnDelete();
            $table->string('party_type', 30)->default('customer');
            $table->unsignedInteger('free_days')->default(7);
            $table->decimal('lost_charge_per_crate', 12, 2)->default(0);
            $table->boolean('auto_add_to_next_bill')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crate_charge_rules');
        Schema::dropIfExists('crate_stocks');
        Schema::dropIfExists('crate_transactions');
    }
};
