<?php

use App\Enums\ChequeStatus;
use App\Enums\InterestType;
use App\Enums\LoanStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cheques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('financial_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('direction', 20)->default('received');
            $table->foreignId('party_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->string('bank_name', 120)->nullable();
            $table->string('cheque_no', 40);
            $table->date('cheque_date');
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('status', 25)->default(ChequeStatus::RECEIVED->value);
            $table->date('deposited_date')->nullable();
            $table->date('cleared_date')->nullable();
            $table->date('bounced_date')->nullable();
            $table->decimal('bounce_charge', 14, 2)->default(0);
            $table->foreignId('receipt_id')->nullable()->constrained('receipts')->nullOnDelete();
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->string('remarks', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'direction', 'status']);
            $table->index(['company_id', 'cheque_date']);
        });

        Schema::create('bank_statement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bank_id')->constrained('banks')->cascadeOnDelete();
            $table->date('statement_date');
            $table->string('description', 255)->nullable();
            $table->string('ref_no', 100)->nullable();
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);
            $table->boolean('is_reconciled')->default(false);
            $table->foreignId('matched_voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'bank_id', 'is_reconciled']);
        });

        Schema::create('supplier_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('financial_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('advance_no', 60);
            $table->date('date');
            $table->foreignId('supplier_id')->constrained('parties')->restrictOnDelete();
            $table->string('mode', 25)->default('cash');
            $table->decimal('amount', 14, 2)->default(0);
            $table->decimal('adjusted_amount', 14, 2)->default(0);
            $table->string('ref_no', 100)->nullable();
            $table->foreignId('challan_id')->nullable()->constrained('challans')->nullOnDelete();
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->string('remarks', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'advance_no']);
            $table->index(['company_id', 'supplier_id']);
        });

        Schema::create('supplier_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('financial_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('loan_no', 60);
            $table->foreignId('supplier_id')->constrained('parties')->restrictOnDelete();
            $table->decimal('principal_amount', 14, 2)->default(0);
            $table->string('interest_type', 20)->default(InterestType::SIMPLE->value);
            $table->decimal('interest_rate_percent', 6, 2)->default(0);
            $table->date('start_date');
            $table->date('due_date')->nullable();
            $table->decimal('recovered_principal', 14, 2)->default(0);
            $table->decimal('recovered_interest', 14, 2)->default(0);
            $table->unsignedInteger('recovery_priority')->default(1);
            $table->string('status', 25)->default(LoanStatus::ACTIVE->value);
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->string('remarks', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'loan_no']);
            $table->index(['company_id', 'supplier_id', 'status']);
        });

        Schema::create('supplier_loan_repayments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('loan_id')->constrained('supplier_loans')->cascadeOnDelete();
            $table->foreignId('patti_id')->nullable()->constrained('pattis')->nullOnDelete();
            $table->date('date');
            $table->decimal('principal_paid', 14, 2)->default(0);
            $table->decimal('interest_paid', 14, 2)->default(0);
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->string('remarks', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('loan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_loan_repayments');
        Schema::dropIfExists('supplier_loans');
        Schema::dropIfExists('supplier_advances');
        Schema::dropIfExists('bank_statement_lines');
        Schema::dropIfExists('cheques');
    }
};
