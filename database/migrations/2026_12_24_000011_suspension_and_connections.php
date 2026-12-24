<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * For the platform admin:
 * - a shop can be stopped by hand (suspended_at), whatever its paid_until date says
 * - one line per user + IP address + browser, so the admin sees who connected, from where, and when
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable()->after('paid_until');
        });

        Schema::create('user_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('ip', 45);
            $table->string('user_agent', 255);
            $table->char('fingerprint', 40); // sha1 of ip + browser, to find the line again
            $table->timestamp('first_seen_at')->useCurrent();
            $table->timestamp('last_seen_at')->useCurrent();

            $table->unique(['user_id', 'fingerprint']);
            $table->index('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_connections');
        Schema::table('shops', fn (Blueprint $table) => $table->dropColumn('suspended_at'));
    }
};
