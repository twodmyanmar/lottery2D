<?php

namespace App\Console\Commands;
use App\Services\SetIndexCrawlerService;
use App\Models\Result;
use Carbon\Carbon;
use Illuminate\Console\Command;

class RecordSetResult extends Command
{

    protected $signature = 'set:record-result';
    protected $description = 'Fetch SET index data and record the 2D result if within an open time.';
    protected $crawlerService;

    public function __construct(SetIndexCrawlerService $crawlerService)
    {
        parent::__construct();
        $this->crawlerService = $crawlerService;
    }

    public function handle()
    {
        $timezone = SetIndexCrawlerService::TIMEZONE;
        $openTime = $this->crawlerService->getCurrentOpenTime();

        if (!$openTime) {
            $this->info('Not an official open time. Skipping save.');
            return Command::SUCCESS;
        }

        $setIndexData = $this->crawlerService->fetchSetData();
        $twod = $this->crawlerService->calculateTwoDigit($setIndexData['set'], $setIndexData['value']);
        $currentTime = Carbon::now($timezone);

        // မှတ်တမ်းရှိမရှိ စစ်ဆေးခြင်း
        $existingRecord = Result::where('open_time', $openTime)
            ->whereDate('recorded_at', $currentTime->format('Y-m-d'))
            ->exists();

        if ($existingRecord) {
            $this->warn("Result for {$openTime} is already recorded today. Skipping.");
            return Command::SUCCESS;
        }

        Result::create([
            'set' => $setIndexData['set'],
            'value' => $setIndexData['value'],
            'number' => $twod,
            'status' => $setIndexData['status'],
            'recorded_at' => $currentTime,
            'open_time' => $openTime,
        ]);

        $this->info("Successfully recorded result for {$openTime}. 2D: {$twod}");
        return Command::SUCCESS;
    }
}
