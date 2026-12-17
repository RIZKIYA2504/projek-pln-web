<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan "Mengerti" per pengguna. Satu pengguna menekan Mengerti tidak mempengaruhi pengguna lain.
 * Bila admin mengubah pengumuman setelah dibaca, pengumuman itu muncul lagi (updated_at > dibaca_pada).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengumuman_dibaca')) {
            return;
        }

        Schema::create('pengumuman_dibaca', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pengumuman_id')->constrained('pengumumans')->cascadeOnDelete();
            $table->timestamp('dibaca_pada');
            $table->timestamps();

            $table->unique(['user_id', 'pengumuman_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman_dibaca');
    }
};
