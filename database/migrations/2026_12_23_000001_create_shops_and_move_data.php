<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v2: a shop is its own record, and several users (owner + cashiers) can work in it.
 * Customers and transactions now belong to the shop (shop_id), not to one user.
 * Existing data is moved: each existing user becomes the owner of a new shop.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('business_type', 20)->default('other'); // App\Enums\BusinessType
            $table->string('phone', 20)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('ice', 15)->nullable(); // Moroccan company id, optional
            $table->json('cashier_permissions')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('role', 10)->default('owner')->after('shop_id'); // App\Enums\Role
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            // who typed it (owner or cashier); kept if that user is removed later
            $table->foreignId('created_by')->nullable()->after('customer_id')->constrained('users')->nullOnDelete();
        });

        // Move existing data: one shop per existing user
        foreach (DB::table('users')->orderBy('id')->get() as $user) {
            $shopId = DB::table('shops')->insertGetId([
                'name' => $user->shop_name ?: $user->name,
                'business_type' => 'other',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('users')->where('id', $user->id)->update(['shop_id' => $shopId, 'role' => 'owner']);
            DB::table('customers')->where('user_id', $user->id)->update(['shop_id' => $shopId]);
            DB::table('transactions')->where('user_id', $user->id)
                ->update(['shop_id' => $shopId, 'created_by' => $user->id]);
        }

        // Remove the old per-user columns (foreign key, then indexes, then the column)
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropIndex(['user_id', 'name']);
            $table->dropIndex(['user_id', 'phone']);
            $table->dropColumn('user_id');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropIndex(['user_id', 'occurred_at']);
            $table->dropColumn('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('shop_name');
        });

        // Now every row has a shop: make it required and index it for fast scoped queries
        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable(false)->change();
            $table->index(['shop_id', 'name']);
            $table->index(['shop_id', 'phone']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable(false)->change();
            $table->index(['shop_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('shop_name', 120)->nullable()->after('name');
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        // Give each shop's data back to its owner
        foreach (DB::table('users')->where('role', 'owner')->get() as $owner) {
            $shop = DB::table('shops')->find($owner->shop_id);
            DB::table('users')->where('id', $owner->id)->update(['shop_name' => $shop?->name]);
            DB::table('customers')->where('shop_id', $owner->shop_id)->update(['user_id' => $owner->id]);
            DB::table('transactions')->where('shop_id', $owner->shop_id)->update(['user_id' => $owner->id]);
        }
        DB::table('users')->where('role', '!=', 'owner')->delete();

        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign(['shop_id']);
            $table->dropIndex(['shop_id', 'name']);
            $table->dropIndex(['shop_id', 'phone']);
            $table->dropColumn('shop_id');
            $table->index(['user_id', 'name']);
            $table->index(['user_id', 'phone']);
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['shop_id']);
            $table->dropForeign(['created_by']);
            $table->dropIndex(['shop_id', 'occurred_at']);
            $table->dropColumn(['shop_id', 'created_by']);
            $table->index(['user_id', 'occurred_at']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['shop_id']);
            $table->dropColumn(['shop_id', 'role']);
        });
        Schema::dropIfExists('shops');
    }
};
