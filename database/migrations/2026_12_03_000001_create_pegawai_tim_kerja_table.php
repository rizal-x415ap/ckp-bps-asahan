<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pegawai_tim_kerja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawais')->onDelete('cascade');
            $table->foreignId('tim_kerja_id')->constrained('tim_kerjas')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['pegawai_id', 'tim_kerja_id'], 'pegawai_tim_kerja_unique');
        });

        // Migrasi data keanggotaan tim kerja eksisting dari pegawais.tim_kerja ke tabel pivot
        $timByName = DB::table('tim_kerjas')
            ->get()
            ->keyBy(fn($t) => mb_strtolower(trim($t->nama_tim)));

        $pegawais = DB::table('pegawais')
            ->whereNotNull('tim_kerja')
            ->whereNotIn('tim_kerja', ['', '-'])
            ->get();

        $now = now();
        foreach ($pegawais as $p) {
            $key = mb_strtolower(trim($p->tim_kerja));
            if (isset($timByName[$key])) {
                DB::table('pegawai_tim_kerja')->updateOrInsert(
                    [
                        'pegawai_id' => $p->id,
                        'tim_kerja_id' => $timByName[$key]->id,
                    ],
                    [
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pegawai_tim_kerja');
    }
};
