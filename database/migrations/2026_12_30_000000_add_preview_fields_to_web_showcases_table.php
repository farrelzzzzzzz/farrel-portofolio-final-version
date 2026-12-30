<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('web_showcases', function (Blueprint $t) {
            $t->string('category', 60)->nullable();
            $t->string('meta_title')->nullable();
            $t->string('thumbnail_status', 20)->nullable();
            $t->string('thumbnail_source', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('web_showcases', function (Blueprint $t) {
            $t->dropColumn(['category', 'meta_title', 'thumbnail_status', 'thumbnail_source']);
        });
    }
};
