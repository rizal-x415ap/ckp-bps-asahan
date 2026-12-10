<?php

use App\Models\FungsionalKonten;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'ksk')->update(['role' => 'staf']);

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'kepala', 'kasi', 'staf') NOT NULL DEFAULT 'staf'");

        if (Schema::hasTable('fungsional_kontens')) {
            FungsionalKonten::all()->each(function (FungsionalKonten $konten) {
                $roles = $konten->target_roles;
                if (is_array($roles) && in_array('ksk', $roles, true)) {
                    $updated = collect($roles)
                        ->map(fn($r) => $r === 'ksk' ? 'staf' : $r)
                        ->unique()
                        ->values()
                        ->all();
                    $konten->update(['target_roles' => $updated]);
                }
            });
        }
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'kepala', 'kasi', 'staf', 'ksk') NOT NULL DEFAULT 'staf'");
    }
};
