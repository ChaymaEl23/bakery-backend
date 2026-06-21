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
    Schema::create('daily_reports', function (Blueprint $table) {
        $table->id();
        $table->date('report_date')->unique();
        $table->decimal('total_sales', 10, 2)->default(0);
        $table->integer('total_orders')->default(0);
        $table->decimal('total_cost', 10, 2)->default(0);
        $table->decimal('profit', 10, 2)->default(0);
        $table->decimal('waste_amount', 10, 2)->default(0);
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_reports');
    }
};
