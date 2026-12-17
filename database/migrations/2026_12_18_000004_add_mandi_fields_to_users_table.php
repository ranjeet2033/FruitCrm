<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->nullOnDelete();
            $table->foreignId('default_branch_id')->nullable()->after('company_id')->constrained('branches')->nullOnDelete();
            $table->string('locale', 5)->default('en')->after('email');
            $table->string('mobile', 20)->nullable()->after('locale')->index();
            $table->boolean('is_active')->default(true)->after('mobile')->index();
            $table->foreignId('created_by')->nullable()->after('remember_token')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('updated_by');
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('default_branch_id');
            $table->dropConstrainedForeignId('company_id');
            $table->dropColumn(['locale', 'mobile', 'is_active', 'deleted_at']);
        });
    }
};
