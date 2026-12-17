<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel mentor pembimbing. Sebelumnya tabel ini hanya dibuat manual (tidak ada migrasinya),
 * sehingga `migrate:fresh` menghasilkan database yang tidak lengkap.
 *
 * Aman dijalankan di database lama: bila tabel sudah ada, hanya kekurangannya yang dilengkapi
 * (kolom user_id, foreign key ke bidang) dan kolom password_awal_encrypted yang tidak dipakai dibuang.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pembimbing_magangs')) {
            Schema::create('pembimbing_magangs', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email');
                $table->foreignId('bidang_id')->constrained('bidang');
                $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            return;
        }

        if (! Schema::hasColumn('pembimbing_magangs', 'user_id')) {
            Schema::table('pembimbing_magangs', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            });
        }

        if (Schema::hasColumn('pembimbing_magangs', 'password_awal_encrypted')) {
            Schema::table('pembimbing_magangs', function (Blueprint $table) {
                $table->dropColumn('password_awal_encrypted');
            });
        }

        $adaFkBidang = collect(Schema::getForeignKeys('pembimbing_magangs'))
            ->contains(fn ($fk) => in_array('bidang_id', $fk['columns'], true));

        if (! $adaFkBidang) {
            Schema::table('pembimbing_magangs', function (Blueprint $table) {
                $table->foreign('bidang_id')->references('id')->on('bidang');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pembimbing_magangs');
    }
};
