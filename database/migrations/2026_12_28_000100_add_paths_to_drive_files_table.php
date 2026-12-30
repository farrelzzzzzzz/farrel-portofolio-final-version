<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drive_files', function (Blueprint $t) {
            $t->string('disk', 20)->nullable();
            $t->string('path')->nullable();
            $t->string('md5', 32)->nullable();
            $t->unique(['disk', 'path']);
        });
    }

    public function down(): void
    {
        Schema::table('drive_files', function (Blueprint $t) {
            $t->dropUnique(['disk', 'path']);
            $t->dropColumn(['disk', 'path', 'md5']);
        });
    }
};
