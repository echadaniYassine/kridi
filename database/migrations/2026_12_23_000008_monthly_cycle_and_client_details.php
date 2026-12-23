<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v3: kridi is paid monthly (end of month + 5 days), so per-client terms and limits go away.
 * Clients get first name, last name and address. Cheques are no longer tracked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('first_name', 60)->default('')->after('name');
            $table->string('last_name', 60)->nullable()->after('first_name');
            $table->string('address', 255)->nullable()->after('phone');
            // the owner let a blocked client take credit again, until this day
            $table->date('credit_unlocked_until')->nullable()->after('whatsapp_consent_at');
        });

        // "Fatima Zahra Alaoui" -> first "Fatima", last "Zahra Alaoui" (fixable by hand later)
        DB::table('customers')->select(['id', 'name'])->orderBy('id')->chunkById(500, function ($rows) {
            foreach ($rows as $row) {
                $parts = preg_split('/\s+/u', trim((string) $row->name), 2);
                DB::table('customers')->where('id', $row->id)->update([
                    'first_name' => mb_substr($parts[0] ?? '', 0, 60),
                    'last_name' => isset($parts[1]) ? mb_substr($parts[1], 0, 60) : null,
                ]);
            }
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['payment_term', 'credit_limit']);
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn('default_payment_term');
        });

        Schema::dropIfExists('guarantees');
    }

    public function down(): void
    {
        (require __DIR__.'/2026_12_23_000007_create_guarantees_table.php')->up();

        Schema::table('shops', function (Blueprint $table) {
            $table->string('default_payment_term', 10)->default('30')->after('business_type');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('payment_term', 10)->nullable()->after('note');
            $table->decimal('credit_limit', 12, 2)->nullable()->after('payment_term');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'last_name', 'address', 'credit_unlocked_until']);
        });
    }
};
