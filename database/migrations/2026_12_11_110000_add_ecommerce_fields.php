<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->string('category')->nullable();
            $t->string('image')->nullable();
        });
        // এক চেকআউটের একাধিক প্রোডাক্টে একই Transaction ID থাকবে
        Schema::table('orders', fn (Blueprint $t) => $t->dropUnique(['trx_id']));
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['category', 'image']));
    }
};
