<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->string('default_access_email')->nullable();
            $t->string('default_access_password')->nullable();
            $t->text('default_access_note')->nullable();
            $t->string('default_access_file')->nullable();
            $t->string('default_access_file_name')->nullable();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::table('products', function (Blueprint $t) {
            $t->dropColumn([
                'default_access_email',
                'default_access_password',
                'default_access_note',
                'default_access_file',
                'default_access_file_name',
            ]);
        });
    }
};
