<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cheques, LCN and other guarantees a customer leaves at the shop
        Schema::create('guarantees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20)->default('cheque');
            $table->string('status', 20)->default('pending');
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('bank', 80)->nullable();
            $table->string('reference', 60)->nullable(); // cheque number
            $table->date('due_date')->nullable();        // date written on the cheque
            $table->string('photo_path')->nullable();    // private disk, never public
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('settled_at')->nullable();
            $table->foreignId('settled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['shop_id', 'status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guarantees');
    }
};
