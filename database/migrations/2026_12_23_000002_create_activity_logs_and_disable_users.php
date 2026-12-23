<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v2: an activity log per shop (who added, changed or deleted what),
 * and a way to switch a cashier off without deleting their history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 20);        // created | updated | deleted
            $table->string('subject_type', 40);  // customer | transaction
            $table->unsignedBigInteger('subject_id');
            $table->json('properties')->nullable(); // names, amounts, before/after
            $table->timestamp('created_at')->useCurrent();

            $table->index(['shop_id', 'created_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('disabled_at')->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('disabled_at');
        });
        Schema::dropIfExists('activity_logs');
    }
};
