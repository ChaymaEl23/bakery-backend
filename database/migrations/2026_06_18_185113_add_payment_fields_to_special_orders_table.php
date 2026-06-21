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
       Schema::table('special_orders', function (Blueprint $table) {
            $table->decimal('deposit_amount', 10, 2)->default(0)->after('total_amount');
            $table->enum('payment_status', ['unpaid', 'deposit_paid', 'paid'])->default('unpaid')->after('deposit_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('special_orders', function (Blueprint $table) {
            $table->dropColumn(['deposit_amount', 'payment_status']);
        });
    }
};
