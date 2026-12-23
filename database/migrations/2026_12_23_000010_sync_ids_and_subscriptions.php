<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * - uuid on clients and operations: a phone offline can create them, and sending them twice
 *   never makes a double (the uuid is the key)
 * - shops.paid_until: the subscription, paid in cash, entered by the platform admin
 * - users.is_admin: the platform admin (you), not a shop owner
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['customers', 'transactions'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->uuid('uuid')->nullable()->after('id');
            });

            DB::table($table)->whereNull('uuid')->select('id')->orderBy('id')->chunkById(500, function ($rows) use ($table) {
                foreach ($rows as $row) {
                    DB::table($table)->where('id', $row->id)->update(['uuid' => (string) Str::uuid7()]);
                }
            });

            Schema::table($table, function (Blueprint $t) {
                $t->unique('uuid');
            });
        }

        Schema::table('shops', function (Blueprint $table) {
            $table->date('paid_until')->nullable()->after('business_type'); // null = no limit
        });
        // shops already using Kridi get one free month from the upgrade
        DB::table('shops')->update(['paid_until' => now()->addMonthNoOverflow()->toDateString()]);

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('role');
        });

        // cash payments for the subscription, as the admin records them
        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2)->nullable();
            $table->date('paid_until');
            $table->string('note', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_admin'));
        Schema::table('shops', fn (Blueprint $t) => $t->dropColumn('paid_until'));
        foreach (['transactions', 'customers'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropUnique(['uuid']);
                $t->dropColumn('uuid');
            });
        }
    }
};
