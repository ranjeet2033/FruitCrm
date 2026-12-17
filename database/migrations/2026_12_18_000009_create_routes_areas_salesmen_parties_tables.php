<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'name']);
        });

        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('route_id')->nullable()->constrained('routes')->nullOnDelete();
            $table->string('name', 120);
            $table->string('collection_day', 30)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'name']);
        });

        Schema::create('salesmen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20)->default('salesman');
            $table->string('name', 150);
            $table->string('mobile', 20)->nullable()->index();
            $table->decimal('commission_percent', 12, 2)->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'name']);
        });

        Schema::create('parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('type', 20)->default('customer')->index();
            $table->string('code', 30);
            $table->string('name', 160);
            $table->string('name_hindi', 160)->nullable();
            $table->string('shop_name', 160)->nullable();
            $table->string('mobile', 20)->nullable()->index();
            $table->string('alt_mobile', 20)->nullable()->index();
            $table->string('whatsapp_no', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('village_city', 120)->nullable();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->string('gstin', 20)->nullable();
            $table->string('pan', 20)->nullable();
            $table->text('aadhaar')->nullable();
            $table->string('aadhaar_last4', 4)->nullable();
            $table->string('photo')->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->string('dr_cr', 5)->default('dr');
            $table->decimal('credit_limit', 14, 2)->default(0);
            $table->unsignedSmallInteger('credit_days')->default(0);
            $table->unsignedTinyInteger('collection_cycle_days')->nullable();
            $table->foreignId('default_salesman_id')->nullable()->constrained('salesmen')->nullOnDelete();
            $table->decimal('default_commission_percent', 12, 2)->nullable();
            $table->string('bank_name', 150)->nullable();
            $table->string('bank_account_no', 50)->nullable();
            $table->string('bank_ifsc', 20)->nullable();
            $table->string('bank_branch', 150)->nullable();
            $table->text('notes')->nullable();
            $table->string('risk_rating', 5)->default('A');
            $table->unsignedBigInteger('ledger_id')->nullable()->index();
            $table->foreignId('merged_into_party_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_blocked')->default(false)->index();
            $table->string('blocked_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'name']);
            $table->index(['company_id', 'type', 'is_active']);
        });

        Schema::create('ledger_placeholders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('party_id')->constrained('parties')->cascadeOnDelete();
            $table->string('account_name', 160);
            $table->string('group_type', 40)->default('sundry_party');
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->string('dr_cr', 5)->default('dr');
            $table->string('status', 30)->default('pending_accounts');
            $table->unsignedBigInteger('synced_ledger_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'party_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_placeholders');
        Schema::dropIfExists('parties');
        Schema::dropIfExists('salesmen');
        Schema::dropIfExists('areas');
        Schema::dropIfExists('routes');
    }
};
