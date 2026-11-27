<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FungsionalKonten extends Model
{
    use HasFactory;

    protected $table = 'fungsional_kontens';

    protected $fillable = [
        'judul',
        'slug',
        'deskripsi',
        'konten',
        'file_pdf',
        'file_nama_asli',
        'file_ukuran',
        'urutan',
        'is_active',
        'is_system',
        'target_roles',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_system' => 'boolean',
        'urutan' => 'integer',
        'file_ukuran' => 'integer',
        'target_roles' => 'array',
    ];

    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->slug)) {
                $model->slug = Str::slug($model->judul);
            }
        });
    }

    /**
     * Memeriksa apakah sub menu ini boleh dilihat oleh pengguna tertentu
     */
    public function isVisibleForUser(?User $user): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if (!$user) {
            return false;
        }

        // Admin selalu dapat melihat seluruh sub menu
        if ($user->isAdmin()) {
            return true;
        }

        $roles = $this->target_roles ?? [];

        // Jika target_roles kosong atau berisi 'semua', terbuka untuk seluruh pegawai
        if (empty($roles) || in_array('semua', $roles)) {
            return true;
        }

        // Cek kecocokan role spesifik (staf, kasi, kepala, ksk, admin)
        if (in_array($user->role, $roles)) {
            return true;
        }

        // Cek apakah ada target 'fungsional' dan user berstatus fungsional
        if (in_array('fungsional', $roles) && $user->isFungsional()) {
            return true;
        }

        return false;
    }

    /**
     * Label daftar role target untuk tampilan badge
     */
    public function getTargetRolesLabelsAttribute(): array
    {
        $roles = $this->target_roles ?? [];
        if (empty($roles) || in_array('semua', $roles)) {
            return ['Semua Pegawai'];
        }

        $map = [
            'staf' => 'Staf Pelaksana',
            'fungsional' => 'Fungsional',
            'kasi' => 'Kasi / Kasubbag',
            'kepala' => 'Kepala BPS',
            'ksk' => 'KSK',
            'admin' => 'Admin',
        ];

        $labels = [];
        foreach ($roles as $r) {
            $labels[] = $map[$r] ?? ucfirst($r);
        }

        return $labels;
    }

    /**
     * URL publik file PDF
     */
    public function getFilePdfUrlAttribute(): ?string
    {
        if (!empty($this->file_pdf)) {
            return asset('storage/' . $this->file_pdf);
        }
        return null;
    }

    /**
     * Cek apakah dokumen PDF ada dan tersedia di storage
     */
    public function hasPdf(): bool
    {
        return !empty($this->file_pdf) && Storage::disk('public')->exists($this->file_pdf);
    }

    /**
     * Format ukuran file menjadi KB atau MB
     */
    public function getFormattedFileSizeAttribute(): string
    {
        if (empty($this->file_ukuran)) {
            return '0 KB';
        }

        $bytes = (float) $this->file_ukuran;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        return number_format($bytes / 1024, 0) . ' KB';
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
