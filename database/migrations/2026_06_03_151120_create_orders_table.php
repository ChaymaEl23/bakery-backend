<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('orders', function (Blueprint $table) {
        $table->id();
        $table->foreignId('customer_id')->nullable()->constrained()->onDelete('set null');
        $table->string('order_number')->unique();
        $table->decimal('total_amount', 10, 2);
        $table->decimal('paid_amount', 10, 2);
        $table->enum('payment_method', ['cash', 'card'])->default('cash');
        $table->enum('status', ['completed', 'cancelled'])->default('completed');
        $table->foreignId('served_by')->constrained('users')->onDelete('cascade');
        $table->timestamp('order_date')->useCurrent();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
