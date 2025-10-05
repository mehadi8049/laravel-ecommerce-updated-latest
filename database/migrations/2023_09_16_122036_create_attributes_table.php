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
        Schema::create('attributes', function (Blueprint $table) {
            $table->id('id');
            $table->unsignedBigInteger('item_id')->nullable();
            $table->string('name')->nullable();
            $table->string('keyword')->nullable();
            $table->timestamps();

            $table->foreign('item_id')
                  ->references('id')->on('items')
                  ->onDelete('set null');
        });

        Schema::create('attribute_options', function (Blueprint $table) {
            $table->id('id');
            $table->unsignedBigInteger('attribute_id')->nullable();
            $table->string('name')->nullable();
            $table->double('price')->default(0);
            $table->string('keyword')->nullable();
            $table->string('stock')->default('unlimited');
            $table->timestamps();

            $table->foreign('attribute_id')
                  ->references('id')->on('attributes')
                  ->onDelete('set null');
        });

          Schema::create('galleries', function (Blueprint $table) {
            $table->id('id');
            $table->unsignedInteger('item_id');
            $table->string('photo')->nullable();
            $table->timestamps();

            // If you want to enforce foreign key with items table:
            $table->foreign('item_id')->references('id')->on('items')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attributes');
        Schema::dropIfExists('attribute_options');
        Schema::dropIfExists('galleries');
    }
};
