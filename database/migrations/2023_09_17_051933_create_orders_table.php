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
            $table->unsignedInteger('user_id')->nullable();
            $table->text('cart')->nullable();
            $table->string('currency_sign')->nullable();
            $table->string('currency_value')->nullable();
            $table->text('discount')->nullable();
            $table->text('shipping')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('txnid')->nullable();
            $table->double('tax')->default(0);
            $table->string('charge_id')->nullable();
            $table->string('transaction_number')->nullable();
            $table->string('order_status')->nullable();
            $table->text('shipping_info')->nullable();
            $table->text('billing_info')->nullable();
            $table->string('payment_status')->nullable();
            $table->double('state_price')->default(0);
            $table->text('state')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('track_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order_id')->nullable();
            $table->string('title')->nullable();
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
    */
    public function down(): void
    {
        Schema::dropIfExists('orders');
        Schema::dropIfExists('track_orders');
    }
};
