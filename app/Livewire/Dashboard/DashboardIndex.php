<?php

namespace App\Livewire\Dashboard;

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

class DashboardIndex extends Component
{
    #[Url]
    public int $bulan;

    #[Url]
    public int $tahun;

    public function mount(): void
    {
        $this->bulan = (int) request()->input('bulan', $this->bulan ?? date('n'));
        $this->tahun = (int) request()->input('tahun', $this->tahun ?? date('Y'));
    }

    public function updatedBulan(): void
    {
        $this->dispatchCharts();
    }

    public function updatedTahun(): void
    {
        $this->dispatchCharts();
    }

    private function dispatchCharts(): void
    {
        $data = DashboardController::buildDashboardData(Auth::user(), $this->bulan, $this->tahun);

        $this->dispatch('dashboard-updated', [
            'trendChartData' => $data['trendChartData'] ?? null,
            'statusDistribution' => $data['statusDistribution'] ?? null,
            'teamChartData' => $data['teamChartData'] ?? null,
            'teamTrendChartData' => $data['teamTrendChartData'] ?? null,
            'teamStatusDistribution' => $data['teamStatusDistribution'] ?? null,
            'myTrendChartData' => $data['myTrendChartData'] ?? null,
            'myFourElements' => $data['myFourElements'] ?? null,
        ]);
    }

    public function render()
    {
        $data = DashboardController::buildDashboardData(Auth::user(), $this->bulan, $this->tahun);
        return view('livewire.dashboard.dashboard-index', $data);
    }
}
