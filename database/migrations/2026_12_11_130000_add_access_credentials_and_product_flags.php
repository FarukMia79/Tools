<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->string('access_email')->nullable();
            $t->string('access_password')->nullable();
            $t->string('access_file')->nullable();
            $t->string('access_file_name')->nullable();
        });

        Schema::table('products', function (Blueprint $t) {
            $t->string('badge')->nullable();
            $t->boolean('is_featured')->default(true);
            $t->boolean('is_flash_deal')->default(false);
            $t->unsignedTinyInteger('rating')->default(5);
            $t->unsignedInteger('reviews_count')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropColumn(['access_email', 'access_password', 'access_file', 'access_file_name']);
        });

        Schema::table('products', function (Blueprint $t) {
            $t->dropColumn(['badge', 'is_featured', 'is_flash_deal', 'rating', 'reviews_count']);
        });
    }
};
