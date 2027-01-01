<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('project_media')) {
            return; // sudah dibuat lewat SQL Editor
        }
        Schema::create('project_media', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('type', 5); // image | video
            $t->string('path');
            $t->string('name');
            $t->string('mime_type')->nullable();
            $t->unsignedBigInteger('size')->default(0);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->index(['project_id', 'type', 'sort_order']);
        });

        // Supabase: tutup akses API publik; Laravel (pemilik tabel) tetap bisa
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE project_media ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_media');
    }
};
