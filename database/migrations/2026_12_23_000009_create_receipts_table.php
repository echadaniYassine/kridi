<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One receipt per client per month, made automatically when that month's kridi is fully paid
 * (even if it is paid late, in a later month). Like a Redal or Orange bill: period, due date, paid date.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->date('month');                     // first day of the month the credit was taken in
            $table->decimal('credit_total', 12, 2);    // what was taken that month
            $table->unsignedSmallInteger('credit_count');
            $table->date('due_date');                  // the 5th of the next month
            $table->dateTime('paid_at');               // when the last part was paid
            $table->unsignedInteger('days_late')->default(0);
            $table->json('lines');                     // credits and the payments that cleared them
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['customer_id', 'month']);
            $table->index(['shop_id', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
