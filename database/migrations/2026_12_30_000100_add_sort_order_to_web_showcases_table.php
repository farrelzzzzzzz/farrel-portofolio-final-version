<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('web_showcases', function (Blueprint $t) {
            $t->unsignedInteger('sort_order')->default(0);
            $t->index(['is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::table('web_showcases', function (Blueprint $t) {
            $t->dropIndex(['is_published', 'sort_order']);
            $t->dropColumn('sort_order');
        });
    }
};
