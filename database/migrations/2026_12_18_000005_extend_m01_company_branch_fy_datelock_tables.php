<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('owner_name')->nullable()->after('name_hi');
            $table->string('city', 100)->nullable()->after('address');
            $table->string('state', 100)->nullable()->after('city');
            $table->string('pincode', 12)->nullable()->after('state');
            $table->string('mobile', 20)->nullable()->after('phone');
            $table->string('email')->nullable()->after('mobile');
            $table->string('pan', 20)->nullable()->after('gstin');
            $table->string('mandi_licence_no', 50)->nullable()->after('mandi_license_no');
            $table->date('mandi_licence_expiry')->nullable()->after('mandi_licence_no');
            $table->string('logo')->nullable()->after('mandi_licence_expiry');
            $table->string('signature')->nullable()->after('logo');
            $table->string('bank_name', 150)->nullable()->after('signature');
            $table->string('bank_account_no', 50)->nullable()->after('bank_name');
            $table->string('bank_ifsc', 20)->nullable()->after('bank_account_no');
            $table->string('bank_branch', 150)->nullable()->after('bank_ifsc');
            $table->string('currency', 10)->default('INR')->after('bank_branch');
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->boolean('is_default')->default(false)->after('is_main');
        });

        Schema::table('financial_years', function (Blueprint $table) {
            $table->boolean('is_locked')->default(false)->after('is_closed');
        });

        Schema::table('date_locks', function (Blueprint $table) {
            $table->date('locked_till_date')->nullable()->after('lock_date')->index();
        });
    }

    public function down(): void
    {
        Schema::table('date_locks', function (Blueprint $table) {
            $table->dropColumn('locked_till_date');
        });

        Schema::table('financial_years', function (Blueprint $table) {
            $table->dropColumn('is_locked');
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn('is_default');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'owner_name',
                'city',
                'state',
                'pincode',
                'mobile',
                'email',
                'pan',
                'mandi_licence_no',
                'mandi_licence_expiry',
                'logo',
                'signature',
                'bank_name',
                'bank_account_no',
                'bank_ifsc',
                'bank_branch',
                'currency',
            ]);
        });
    }
};
