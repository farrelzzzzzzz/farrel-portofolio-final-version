<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drive_files', function (Blueprint $t) {
            $t->id();
            $t->string('drive_id')->unique();
            $t->string('name');
            $t->string('mime_type');
            $t->unsignedBigInteger('size');
            $t->text('url')->nullable();
            $t->timestamps();
        });

        Schema::create('web_showcases', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->text('description');
            $t->string('url', 2048);
            $t->string('technologies')->nullable();
            $t->boolean('is_published')->default(false);
            $t->boolean('embeddable')->nullable();
            $t->foreignId('thumbnail_id')->nullable()->constrained('drive_files')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_showcases');
        Schema::dropIfExists('drive_files');
    }
};
