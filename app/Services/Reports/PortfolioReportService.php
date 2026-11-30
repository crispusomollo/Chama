<?php

namespace App\Services\Reports;

use App\Models\Loan;

class PortfolioReportService
{
    public function metrics(): array
    {
        return [
            'loanPortfolio' => $this->loanPortfolio(),
        ];
    }

    public function loanPortfolio(): array
    {
        return [
            'Applications' => Loan::applications()->count(),
            'Review Queue' => Loan::reviewQueue()->count(),
            'Active' => Loan::activeLoans()->count(),
            'Overdue' => Loan::overdueLoans()->count(),
            'Completed' => Loan::completedLoans()->count(),
        ];
    }
}
