<?php 

namespace App\Services\Reports;

class DashboardReportAggregator
{
    public function __construct(
        private LoanReportService $loans,
        private ContributionReportService $contributions,
        private RiskReportService $risk,
        private PortfolioReportService $portfolio
    ) {}


    /*public function dashboard(): array
    {
        return [

            'members' => [
                'totalMembers' => \App\Models\Borrower::count(),
            ],

            'loans' => $this->loans->metrics(),

            'contributions' => $this->contributions->metrics(),

            'risk' => $this->risk->metrics(),

            // FIXED (IMPORTANT)
            'loanPortfolio' => $this->portfolio->loanPortfolio(),

            'charts' => [
                'contributionTrend' => $this->contributions->trend(),
                'disbursementTrend' => $this->loans->disbursementTrend(),
                'recoveryTrend' => $this->loans->recoveryTrend(),
            ],
        ];
    }*/

    public function dashboard(): array
    {
        return [
            'members' => [
                'totalMembers' => \App\Models\Borrower::count(),
            ],

            'loans' => array_merge([
                'totalDisbursed' => 0,
                'totalCollected' => 0,
                'collectionRate' => 0,
                'collectionEfficiency' => 0,
                'recoveryRate' => 0,
                'activePortfolio' => 0,
            ], $this->loans->metrics()),

            'contributions' => array_merge([
                'totalContributions' => 0,
                'thisMonthContributions' => 0,
                'lastMonthContributions' => 0,
            ], $this->contributions->metrics()),

            'risk' => array_merge([
                'parPortfolio' => 0,
                'portfolioAtRisk' => 0,
                'recoveryRate' => 0,
            ], $this->risk->metrics()),

            'portfolio' => $this->portfolio->metrics(),

            'charts' => [
                'contributionTrend' => $this->contributions->trend() ?? collect(),
                'disbursementTrend' => $this->loans->disbursementTrend() ?? collect(),
                'recoveryTrend' => $this->loans->recoveryTrend() ?? collect(),
            ],
        ];
    }

    private function safeCollection($data): \Illuminate\Support\Collection
    {
        if ($data instanceof \Illuminate\Support\Collection) {
            return $data;
        }

        if (is_array($data)) {
            return collect($data);
        }

        return collect();
    }
    
}
