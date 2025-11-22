<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\SetIndexCrawlerService;

class FetchSetHolidays extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'set:fetch-holidays';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch official SET holidays and save to the database.';

    /**
     * Execute the console command.
     */
    public function handle(SetIndexCrawlerService $crawlerService)
    {
        $this->info('Starting to fetch SET holidays...');
        $crawlerService->fetchAndSaveHolidays();
        $this->info('SET holidays fetch complete.');

        return Command::SUCCESS;
    }
}
