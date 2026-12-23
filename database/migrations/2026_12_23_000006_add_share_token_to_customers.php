<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // private link the customer can open without an account; a new token kills the old link
            $table->string('share_token', 64)->nullable()->unique()->after('whatsapp_consent_at');
            $table->timestamp('share_token_created_at')->nullable()->after('share_token');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['share_token']);
            $table->dropColumn(['share_token', 'share_token_created_at']);
        });
    }
};
