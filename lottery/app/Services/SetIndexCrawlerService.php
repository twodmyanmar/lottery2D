<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Symfony\Component\DomCrawler\Crawler;
use DateTime;
use DateTimeZone;
use Carbon\Carbon;
use App\Models\SetHoliday;
use Illuminate\Support\Facades\Log;




class SetIndexCrawlerService
{
    private const SET_URL = 'https://www.set.or.th/th/market/product/stock/overview';
    public const TIMEZONE = 'Asia/Yangon';
    public const OFFICIAL_OPEN_TIMES = ['12:00', '12:01', '16:00', '16:30'];

    private const HOLIDAY_URL = 'https://www.set.or.th/th/investor/products-and-services/trading/trading-calendar';

    /**
     * SET Index ဝဘ်ဆိုဒ်မှ လိုအပ်သောအချက်အလက်များကို ရယူသည်။
     *
     * @return array{set: string, value: string, status: string}
     */
    public function fetchSetData(): array
    {
        try {
            $response = Http::timeout(10)->get(self::SET_URL);
            if ($response->failed()) {
                throw new \Exception("Failed to fetch data from SET website.");
            }
            $dom = new Crawler($response->body());
            return $this->extractValues($dom);
        } catch (\Exception $e) {
            // Error ကို သင့်တော်သလို မှတ်တမ်းတင်နိုင်သည်
            return [
                'set' => '--',
                'value' => '--',
                'status' => 'Data Fetch Error',
            ];
        }
    }

    /**
     * Crawled data မှ SET, Value နှင့် Status များကို ထုတ်ယူသည်။
     */
    private function extractValues(Crawler $dom): array
    {
        $cols = $dom->filter('div.table-index-overview')
            ->filter('table')
            ->eq(1)
            ->filter('tr')
            ->eq(1)
            ->filter('td');

        // Text တွေကို trim လုပ်ပြီး ရှင်းလင်းစွာရယူ
        $set = trim($cols->eq(1)->text());
        $val = trim($cols->eq(7)->text());
        $statusRaw = $dom->filter('div > small.text-end')->text();
        $status = trim(substr($statusRaw, strpos($statusRaw, ':') + 1));

        return [
            'set' => $set,
            'value' => $val,
            'status' => $status
        ];
    }

    /**
     * SET နှင့် Value မှ နှစ်လုံးထီ (2D) ဂဏန်းကို တွက်ချက်သည်။
     * ဥပမာ- set: "1,200.56", value: "30.45B" -> '65' (5 from .56, 5 from 30.45)
     */
    public function calculateTwoDigit(string $set, string $value): string
    {
        // SET ရဲ့ ဒဿမနောက်ဆုံးဂဏန်း (ဥပမာ- 1200.56 မှ 56, 6 ကိုယူ)
        $setDecimalPart = substr($set, strpos($set, '.') + 1);
        $setLastDigit = is_numeric($setDecimalPart) ? substr($setDecimalPart, -1) : '';

        // Value ရဲ့ ဒဿမရှေ့ ဂဏန်းရဲ့ နောက်ဆုံးဂဏန်း (ဥပမာ- 30.45B မှ 30, 0 ကိုယူ)
        $valueIntegerPart = strstr($value, '.', true);
        $valueLastDigit = is_numeric($valueIntegerPart) ? substr($valueIntegerPart, -1) : '';

        // နှစ်လုံးကိုပေါင်း
        return $setLastDigit . $valueLastDigit;
    }

    /**
     * လက်ရှိအချိန်သည် သတ်မှတ်ထားသော ဖွင့်ချိန်များထဲမှ တစ်ခုနှင့် ကိုက်ညီမှုရှိမရှိ စစ်ဆေးပြီး ဖွင့်ချိန်ကို ပြန်ပေးသည်။
     *
     * @return string|null ဖွင့်ချိန် (ဥပမာ: '12:00') သို့မဟုတ် null
     */
    public function getCurrentOpenTime(): ?string
    {
        $currentTime = new DateTime('now', new DateTimeZone(self::TIMEZONE));
        $currentFormattedTime = $currentTime->format('H:i');

        foreach (self::OFFICIAL_OPEN_TIMES as $time) {
            if ($currentFormattedTime === $time) {
                return $time;
            }
        }
        return null;
    }

    /**
     * အားလုံးသော ဖွင့်ချိန်များကို ရယူသည်။
     *
     * @return array<string>
     */
    public function getOpenTimes(): array
    {
        return self::OFFICIAL_OPEN_TIMES;
    }

    /**
     * SET.or.th ဝဘ်ဆိုဒ်မှ Holiday Data များကို Crawl လုပ်ပြီး Database တွင် သိမ်းဆည်းသည်။
     */
    public function fetchAndSaveHolidays(): void
    {
        try {
            $response = Http::timeout(20)->get(self::HOLIDAY_URL);
            if ($response->failed()) {
                throw new \Exception("Failed to fetch holiday data.");
            }

            $dom = new Crawler($response->body());


            $dom->filter('.list-view .row')->each(function (Crawler $node) {

                $dateText = $node->filter('.date')->text();
                $description = $node->filter('.description')->text();


                try {
                    $date = Carbon::parse($dateText)->format('Y-m-d');


                    SetHoliday::updateOrCreate(
                        ['holiday_date' => $date],
                        ['description' => trim($description)]
                    );

                } catch (\Exception $e) {

                    return;
                }
            });

        } catch (\Exception $e) {

            Log::error("Holiday Crawl Error: " . $e->getMessage());
        }
    }

    /**
     * ရက်စွဲတစ်ခုသည် စနေ၊ တနင်္ဂနွေ သို့မဟုတ် Database ထဲက ပိတ်ရက်ဟုတ်မဟုတ် စစ်ဆေးသည်။
     */
    public function isMarketClosed(Carbon $date): bool
    {

        if ($date->isWeekend()) {
            return true;
        }


        $isHoliday = SetHoliday::where('holiday_date', $date->format('Y-m-d'))->exists();

        return $isHoliday;
    }
}
