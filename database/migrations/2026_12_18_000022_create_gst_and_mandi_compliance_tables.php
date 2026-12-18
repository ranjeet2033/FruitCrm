<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('taxability', 20)->default('taxable')->after('gst_percent'); // taxable | exempt | nil_rated
            $table->boolean('is_reverse_charge')->default(false)->after('taxability');
            $table->decimal('mandi_fee_percent', 5, 2)->nullable()->after('mandi_fee_applicable');
        });

        Schema::table('parties', function (Blueprint $table) {
            $table->string('state', 80)->nullable()->after('village_city');
            $table->string('kisan_id', 60)->nullable()->after('aadhaar_last4');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->string('gst_doc_type', 20)->default('tax_invoice')->after('bill_no'); // tax_invoice | bill_of_supply
            $table->boolean('is_reverse_charge')->default(false)->after('gst_doc_type');
            $table->string('place_of_supply_state', 80)->nullable()->after('is_reverse_charge');
            $table->decimal('cgst_amount', 14, 2)->default(0)->after('sub_total');
            $table->decimal('sgst_amount', 14, 2)->default(0)->after('cgst_amount');
            $table->decimal('igst_amount', 14, 2)->default(0)->after('sgst_amount');
            $table->decimal('total_gst_amount', 14, 2)->default(0)->after('igst_amount');
        });

        Schema::table('sale_lines', function (Blueprint $table) {
            $table->string('hsn_code', 20)->nullable()->after('item_id');
            $table->string('taxability', 20)->default('taxable')->after('hsn_code');
            $table->decimal('gst_percent', 5, 2)->default(0)->after('taxability');
            $table->decimal('cgst_amount', 14, 2)->default(0)->after('amount');
            $table->decimal('sgst_amount', 14, 2)->default(0)->after('cgst_amount');
            $table->decimal('igst_amount', 14, 2)->default(0)->after('sgst_amount');
        });

        Schema::create('tds_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 20);
            $table->string('name', 120);
            $table->decimal('rate_percent', 5, 2)->default(0);
            $table->decimal('threshold_amount', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'code']);
        });

        Schema::create('tds_deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('financial_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tds_section_id')->constrained('tds_sections')->restrictOnDelete();
            $table->foreignId('party_id')->constrained('parties')->restrictOnDelete();
            $table->date('date');
            $table->decimal('gross_amount', 14, 2)->default(0);
            $table->decimal('tds_rate', 5, 2)->default(0);
            $table->decimal('tds_amount', 14, 2)->default(0);
            $table->decimal('net_amount', 14, 2)->default(0);
            $table->string('ref_type', 60)->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'date']);
        });

        Schema::create('einvoice_eway_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('doc_type', 20); // einvoice | eway
            $table->string('source_type', 120);
            $table->unsignedBigInteger('source_id');
            $table->string('doc_no', 60);
            $table->string('provider', 60)->default('sandbox');
            $table->string('status', 20)->default('pending'); // pending | success | failed
            $table->string('irn', 100)->nullable();
            $table->string('ack_no', 60)->nullable();
            $table->string('eway_bill_no', 60)->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->string('error_message', 255)->nullable();
            $table->unsignedInteger('attempts')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'doc_type', 'status']);
        });

        Schema::create('mandi_fee_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('financial_year_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('party_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->string('payer_type', 20)->default('buyer'); // buyer | seller
            $table->decimal('sale_value', 14, 2)->default(0);
            $table->decimal('fee_percent', 5, 2)->default(0);
            $table->decimal('fee_amount', 14, 2)->default(0);
            $table->string('source_type', 120)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'date']);
        });

        Schema::create('mandi_return_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('state_name', 80);
            $table->string('template_name', 120);
            $table->json('columns_json');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('compliance_licences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('licence_type', 40); // mandi_licence | gst_registration | fssai | other
            $table->string('licence_no', 80);
            $table->date('issued_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->unsignedInteger('reminder_days')->default(30);
            $table->string('notes', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'expiry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_licences');
        Schema::dropIfExists('mandi_return_templates');
        Schema::dropIfExists('mandi_fee_entries');
        Schema::dropIfExists('einvoice_eway_logs');
        Schema::dropIfExists('tds_deductions');
        Schema::dropIfExists('tds_sections');

        Schema::table('sale_lines', function (Blueprint $table) {
            $table->dropColumn(['hsn_code', 'taxability', 'gst_percent', 'cgst_amount', 'sgst_amount', 'igst_amount']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['gst_doc_type', 'is_reverse_charge', 'place_of_supply_state', 'cgst_amount', 'sgst_amount', 'igst_amount', 'total_gst_amount']);
        });

        Schema::table('parties', function (Blueprint $table) {
            $table->dropColumn(['state', 'kisan_id']);
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['taxability', 'is_reverse_charge', 'mandi_fee_percent']);
        });
    }
};
