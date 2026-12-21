<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->unsignedBigInteger('room_id')->nullable()->index();
            $table->string('nama_penghuni')->nullable(); // salinan teks
            $table->string('kode_kamar')->nullable();    // salinan teks
            $table->string('pelaku');
            $table->string('jenis', 40);
            $table->text('keterangan');
            $table->timestamps();
        });

        Schema::create('room_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('nama_penghuni'); // salinan teks
            $table->date('tanggal_masuk');
            $table->date('tanggal_keluar')->nullable();
            $table->timestamps();
        });

        $this->salinDataLama();
    }

    // Data yang sudah ada sebelum perbaikan ikut dimasukkan ke riwayat.
    private function salinDataLama(): void
    {
        $kamar = DB::table('rooms')->pluck('kode_kamar', 'id');
        $penghuni = DB::table('tenants')->get()->keyBy('id');

        $catat = function ($t, $roomId, $jenis, $ket, $waktu) use ($kamar) {
            DB::table('activity_logs')->insert([
                'tenant_id' => $t?->id, 'room_id' => $roomId,
                'nama_penghuni' => $t?->nama, 'kode_kamar' => $kamar[$roomId] ?? null,
                'pelaku' => 'Sistem (data awal)', 'jenis' => $jenis, 'keterangan' => $ket,
                'created_at' => $waktu, 'updated_at' => $waktu,
            ]);
        };

        foreach ($penghuni as $t) {
            if ($t->room_id) {
                DB::table('room_histories')->insert([
                    'tenant_id' => $t->id, 'room_id' => $t->room_id, 'nama_penghuni' => $t->nama,
                    'tanggal_masuk' => $t->tgl_registrasi,
                    'tanggal_keluar' => $t->status_aktif === 'keluar' ? substr($t->updated_at, 0, 10) : null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $catat($t, $t->room_id, 'penghuni_masuk', 'Terdaftar sebagai penghuni.', $t->tgl_registrasi);
        }

        foreach (DB::table('bills')->where('status', 'lunas')->get() as $b) {
            $catat($penghuni[$b->tenant_id] ?? null, $b->room_id, 'bayar_diterima',
                "Tagihan {$b->bulan}/{$b->tahun} lunas.", $b->tanggal_bayar ?? $b->updated_at);
        }

        foreach (DB::table('complaints')->get() as $c) {
            $catat($penghuni[$c->tenant_id] ?? null, $c->room_id, 'keluhan_dibuat',
                "Mengirim keluhan: {$c->judul}", $c->created_at);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('room_histories');
        Schema::dropIfExists('activity_logs');
    }
};
