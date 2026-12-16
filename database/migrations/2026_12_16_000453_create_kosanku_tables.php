<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kamar')->unique();               // A1, A2, B1, B2
            $table->unsignedTinyInteger('lantai');                // 1 = bawah (A), 2 = atas (B)
            $table->unsignedTinyInteger('kapasitas')->default(3); // maksimal 3
            $table->unsignedInteger('tarif_bulanan');
            $table->text('fasilitas')->nullable();
            $table->string('foto')->nullable();
            $table->enum('status', ['tersedia', 'penuh'])->default('tersedia');
            $table->timestamps();
        });
 
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kode_penghuni')->unique();
            $table->string('nik')->unique();
            $table->string('nama');
            $table->text('alamat')->nullable();
            $table->string('no_hp');
            $table->date('tgl_registrasi');
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->string('foto')->nullable();
            $table->enum('status_aktif', ['aktif', 'keluar'])->default('aktif');
            $table->timestamps();
        });
 
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('nominal');
            $table->date('jatuh_tempo');
            $table->date('tanggal_bayar')->nullable();
            $table->enum('metode_bayar', ['tunai', 'transfer'])->nullable();
            $table->string('bukti_bayar')->nullable();
            $table->string('catatan_admin')->nullable();
            $table->enum('status', ['belum_bayar', 'menunggu_verifikasi', 'lunas'])->default('belum_bayar');
            $table->timestamps();
 
            $table->unique(['tenant_id', 'bulan', 'tahun']); // cegah tagihan ganda per periode
        });
 
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->string('judul');
            $table->text('deskripsi');
            $table->string('foto')->nullable();
            $table->text('tanggapan_admin')->nullable();
            $table->enum('status', ['menunggu', 'diproses', 'selesai'])->default('menunggu');
            $table->timestamps();
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('bills');
        Schema::dropIfExists('tenants');
        Schema::dropIfExists('rooms');
    }
};
