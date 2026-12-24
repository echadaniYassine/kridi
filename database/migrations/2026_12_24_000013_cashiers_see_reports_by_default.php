<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Team members now see the dashboard charts by default; the owner can switch it off per member. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('shops')->whereNotNull('cashier_permissions')->get(['id', 'cashier_permissions']) as $shop) {
            $permissions = json_decode($shop->cashier_permissions, true) ?: [];
            $permissions['view_reports'] = true;
            DB::table('shops')->where('id', $shop->id)->update(['cashier_permissions' => json_encode($permissions)]);
        }
    }

    public function down(): void
    {
        // nothing to undo: the previous value of each shop is not kept
    }
};
