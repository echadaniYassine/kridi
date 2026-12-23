<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            // the term new customers get unless the owner picks another one
            $table->string('default_payment_term', 10)->default('30')->after('business_type');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('payment_term', 10)->nullable()->after('note');        // null = shop default
            $table->decimal('credit_limit', 12, 2)->nullable()->after('payment_term'); // null = no limit
            $table->timestamp('whatsapp_consent_at')->nullable()->after('credit_limit');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['payment_term', 'credit_limit', 'whatsapp_consent_at']);
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn('default_payment_term');
        });
    }
};
