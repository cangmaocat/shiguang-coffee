<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('key', 20)->unique();
            $table->string('name', 20);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('address', 120);
            $table->string('distance_text', 40)->default('距你 320m');
            $table->string('hours_text', 40)->default('营业至 22:00');
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->string('name_en', 60)->nullable();
            $table->string('series', 20)->nullable();          // 拿铁 / 美式 / 特调 等
            $table->string('short_desc', 80)->nullable();       // 列表副标题
            $table->string('description', 200)->nullable();     // 详情页描述
            $table->decimal('price', 10, 2)->default(0);
            $table->string('image', 120);
            $table->decimal('rating', 2, 1)->default(4.8);
            $table->unsignedInteger('rating_count')->default(0);
            $table->string('tag', 20)->nullable();              // 招牌 / 限定 / 新品
            $table->string('fixed_spec', 40)->nullable();       // 甜点固定规格：现烤 · 加热
            $table->json('options')->nullable();                // {cup:[],temp:[],sugar:[]}
            $table->json('defaults')->nullable();               // {cup,temp,sugar}
            $table->boolean('is_drink')->default(true);
            $table->boolean('is_menu')->default(true);
            $table->boolean('is_addon')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kicker', 30);
            $table->string('title', 40);
            $table->string('subtitle', 60);
            $table->string('image', 120);
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('note', 120)->nullable();
            $table->string('coupon_mode', 10)->default('auto');   // auto | manual | none
            $table->unsignedBigInteger('user_coupon_id')->nullable();
            $table->string('invoice_title', 80)->nullable();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('spec_key', 60)->default('fixed');
            $table->string('spec_text', 80);
            $table->json('options')->nullable();
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('unit_price', 10, 2);
            $table->timestamps();
            $table->unique(['cart_id', 'product_id', 'spec_key']);
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title', 40);
            $table->string('type', 12)->default('fixed');       // fixed | percent | free_item
            $table->decimal('value', 10, 2)->default(0);
            $table->decimal('min_order', 10, 2)->default(0);
            $table->decimal('max_discount', 10, 2)->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description', 120)->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_claimable')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('user_coupons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->string('status', 12)->default('unused');    // unused | used
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('rewards', function (Blueprint $table) {
            $table->id();
            $table->string('title', 60);
            $table->unsignedInteger('points_cost');
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'product_id']);
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 20);
            $table->string('contact', 40);
            $table->string('phone', 20);
            $table->string('detail', 160);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('search_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('keyword', 40);
            $table->timestamps();
            $table->index(['user_id', 'keyword']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 40)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained();
            $table->string('pickup_code', 10);
            $table->date('pickup_date')->nullable();
            $table->string('pickup_time', 10);
            $table->string('note', 120)->nullable();
            $table->string('invoice_title', 80)->nullable();
            $table->string('payment_method', 12)->default('wechat');
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('packing_fee', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->string('status', 20)->default('making');    // making | ready | completed | cancelled
            $table->unsignedBigInteger('user_coupon_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->boolean('is_reviewed')->default(false);
            $table->string('after_sale_status', 20)->nullable(); // requested | resolved
            $table->timestamps();
            $table->unique(['store_id', 'pickup_date', 'pickup_code'], 'orders_pickup_unique');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 40);
            $table->string('image', 120);
            $table->string('spec_text', 80);
            $table->json('options')->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('qty');
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['order_items', 'orders', 'search_histories', 'addresses', 'favorites', 'rewards', 'user_coupons', 'coupons', 'cart_items', 'carts', 'banners', 'products', 'stores', 'categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
