<?php

namespace App\Services\Reports;

use App\Models\Contribution;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ContributionReportService
{
    public function metrics(): array
    {
        $thisMonth = Contribution::whereMonth(
            'created_at',
            now()->month
        )->sum('amount');

        $lastMonth = Contribution::whereMonth(
            'created_at',
            now()->subMonth()->month
        )->sum('amount');

        return [
            
            'totalContributions' => Contribution::sum('amount'),

            'thisMonthContributions' => $thisMonth,

            'lastMonthContributions' => $lastMonth,

            'growth' => $lastMonth > 0
                ? (($thisMonth - $lastMonth) / $lastMonth) * 100
                : 0,

            'recentContributions' => Contribution::with('borrower')
                ->latest()
                ->limit(10)
                ->get(),
        ];
    }

    public function trend()
    {
        return Contribution::select(
                DB::raw("strftime('%Y-%m', created_at) as month"),
                DB::raw("SUM(amount) as total")
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();
    }
}