<?php

namespace App\Providers;

use App\Models\CkpPenilaian;
use App\Models\CkpTarget;
use App\Models\SkpTahunan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            if (Auth::check()) {
                $user = Auth::user();
                $tahun = (int) (request('tahun') ?: date('Y'));
                $bulan = (int) (request('bulan') ?: date('n'));

                $sidebarPendingCkpCount = 0;
                $sidebarPendingSkpCount = 0;

                if ($user->isKepala()) {
                    // Pending CKP (Target + Realisasi) yang diajukan ke Kepala
                    $targetCount = CkpTarget::where('bulan', $bulan)
                        ->where('tahun', $tahun)
                        ->where('status', 'diajukan')
                        ->count();

                    $realisasiCount = CkpPenilaian::where('bulan', $bulan)
                        ->where('tahun', $tahun)
                        ->where('status_realisasi', 'diajukan')
                        ->whereHas('user.ckpTargets', function ($q) use ($bulan, $tahun) {
                            $q->where('bulan', $bulan)->where('tahun', $tahun);
                        })
                        ->count();

                    $sidebarPendingCkpCount = $targetCount + $realisasiCount;

                    // Pending SKP Tahunan pegawai yang diajukan ke Kepala
                    $sidebarPendingSkpCount = SkpTahunan::where('tahun', $tahun)
                        ->where('status', 'diajukan')
                        ->where('user_id', '!=', $user->id)
                        ->distinct('user_id')
                        ->count('user_id');

                } elseif ($user->isKasi()) {
                    // Anggota tim kerja yang dibawahi oleh Kasi
                    $myTeamIds = User::subordinatesFor($user)->pluck('id');

                    // Pending CKP staf tim
                    $targetCount = CkpTarget::whereIn('user_id', $myTeamIds)
                        ->where('bulan', $bulan)
                        ->where('tahun', $tahun)
                        ->where('status', 'diajukan')
                        ->count();

                    $realisasiCount = CkpPenilaian::whereIn('user_id', $myTeamIds)
                        ->where('bulan', $bulan)
                        ->where('tahun', $tahun)
                        ->where('status_realisasi', 'diajukan')
                        ->whereHas('user.ckpTargets', function ($q) use ($bulan, $tahun) {
                            $q->where('bulan', $bulan)->where('tahun', $tahun);
                        })
                        ->count();

                    $sidebarPendingCkpCount = $targetCount + $realisasiCount;

                    // Pending SKP Tahunan staf tim
                    $sidebarPendingSkpCount = SkpTahunan::whereIn('user_id', $myTeamIds)
                        ->where('tahun', $tahun)
                        ->where('status', 'diajukan')
                        ->distinct('user_id')
                        ->count('user_id');
                }

                $view->with([
                    'sidebarPendingCkpCount' => $sidebarPendingCkpCount,
                    'sidebarPendingSkpCount' => $sidebarPendingSkpCount,
                ]);
            }
        });
    }
}
