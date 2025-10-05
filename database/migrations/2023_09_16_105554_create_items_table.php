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
        Schema::create('items', function (Blueprint $table) {
            $table->id('id');
            $table->integer('category_id')->default(0);
            $table->integer('subcategory_id')->default(0);
            $table->integer('childcategory_id')->default(0);
            $table->integer('tax_id')->nullable();
            $table->integer('brand_id')->default(0);

            $table->text('name')->nullable();
            $table->text('slug')->nullable();
            $table->string('sku')->nullable();
            $table->text('tags')->nullable();
            $table->text('video')->nullable();
            $table->text('sort_details')->nullable();

            $table->text('specification_name')->nullable();
            $table->text('specification_description')->nullable();
            $table->tinyInteger('is_specification')->default(0);

            $table->text('details')->nullable();
            $table->string('photo')->nullable();

            $table->double('discount_price')->default(0);
            $table->double('previous_price')->default(0);
            $table->integer('stock')->default(0);

            $table->text('meta_keywords')->nullable();
            $table->text('meta_description')->nullable();

            $table->tinyInteger('status')->default(1);
            $table->string('is_type')->nullable();
            $table->string('date')->nullable();
            $table->string('file')->nullable();
            $table->text('link')->nullable();

            $table->enum('file_type', ['file', 'link'])->nullable();

            $table->text('license_name')->nullable();
            $table->text('license_key')->nullable();
            $table->string('item_type')->default('normal');
            $table->string('thumbnail')->nullable();
            $table->text('affiliate_link')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
