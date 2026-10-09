<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materials', function (Blueprint $t) {
            $t->decimal('stock', 14, 4)->default(0);
            $t->decimal('minimum_stock', 14, 4)->default(0);
            $t->string('category', 50)->default('Umum');
            $t->string('location', 150)->nullable();
        });
        Schema::create('service_materials', function (Blueprint $t) {
            $t->id();
            $t->foreignId('service_id')->constrained()->restrictOnDelete();
            $t->foreignId('material_id')->constrained()->restrictOnDelete();
            $t->string('basis', 20);
            $t->boolean('is_active')->default(true);
            $t->decimal('factor', 14, 4);
            $t->text('note')->nullable();
            $t->timestamps();
            $t->unique(['service_id', 'material_id']);
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('material_id')->constrained()->restrictOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('reverses_id')->nullable()->unique()->constrained('stock_movements')->restrictOnDelete();
            $t->uuid('submission_key')->unique();
            $t->string('type', 30);
            $t->string('material_name', 150);
            $t->string('unit', 20);
            $t->decimal('quantity', 14, 4);
            $t->decimal('waste', 14, 4)->default(0);
            $t->decimal('delta', 14, 4);
            $t->decimal('balance_before', 14, 4);
            $t->decimal('balance_after', 14, 4);
            $t->date('occurred_on');
            $t->string('reference', 150)->nullable();
            $t->text('note');
            $t->timestamps();
            $t->index(['material_id', 'id']);
            $t->index(['order_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('service_materials');
        Schema::table('materials', fn (Blueprint $t) => $t->dropColumn(['stock', 'minimum_stock', 'category', 'location']));
    }
};
