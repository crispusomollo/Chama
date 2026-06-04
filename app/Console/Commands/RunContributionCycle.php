<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ContributionEngineService;

class RunContributionCycle extends Command
{
    protected $signature = 'chama:run-cycle';

    protected $description =
        'Generate and update monthly contribution cycles';

    public function handle()
    {
        $service = new ContributionEngineService();

        $service->generateMonthlySchedules();

        $service->processArrears();

        $this->info(
            'Contribution cycle executed successfully.'
        );

        return self::SUCCESS;
    }
}