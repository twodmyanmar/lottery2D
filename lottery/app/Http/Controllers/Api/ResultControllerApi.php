<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\SetIndexCrawlerService;
use App\Models\Result;
use Carbon\Carbon;

class ResultControllerApi extends Controller
{
    protected $crawlerService;

    public function __construct(SetIndexCrawlerService $crawlerService)
    {
        $this->crawlerService = $crawlerService;
    }

    private function getTimezone()
    {
        return config('app.timezone') ?? 'Asia/Yangon';
    }



    private function getTodayRecordedResults(Carbon $currentTime): array
    {
        $results = [];
        $currentDate = $currentTime->format('Y-m-d');
        $timezone = SetIndexCrawlerService::TIMEZONE;

        foreach ($this->crawlerService->getOpenTimes() as $time) {
            $record = Result::where('open_time', $time)
                ->whereDate('recorded_at', $currentDate)
                ->first();

            if ($record) {
                $results[] = [
                    'set' => $record->set,
                    'value' => $record->value,
                    'open_time' => $record->open_time,
                    'twod' => $record->number,
                    'stock_datetime' => $record->recorded_at->format('Y-m-d H:i:s'),
                    'history_id' => $record->id,
                ];
            } else {
                $results[] = [
                    'set' => '--',
                    'value' => '--',
                    'open_time' => $time,
                    'twod' => '--',
                    'stock_datetime' => Carbon::now($timezone)->format('Y-m-d H:i:s'),
                    'history_id' => null,
                ];
            }
        }
        return $results;
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);
        $date = $request->get('date');
        $query = Result::orderBy('recorded_at', 'desc');

        if ($date) {

            try {
                Carbon::parse($date);
                $query->whereDate('recorded_at', $date);
            } catch (\Exception $e) {

            }
        }
        $results = $query->paginate($perPage);
        // $results = [];
        // $currentDate = Carbon::now($this->getTimezone())->format('Y-m-d');
        // $openTimes = $this->crawlerService->getOpenTimes();

        // foreach ($openTimes as $time) {
        //     $record = Result::where('open_time', $time)
        //         ->whereDate('recorded_at', $currentDate)
        //         ->first();

        //     if ($record) {
        //          // Database မှ မှတ်တမ်းကို ပြန်ပေး
        //         $results[] = [
        //             'set' => $record->set,
        //             'value' => $record->value,
        //             'open_time' => $record->open_time,
        //             'twod' => $record->number,
        //             'stock_datetime' => $record->recorded_at->format('Y-m-d H:i:s'),
        //             'history_id' => $record->id,
        //         ];
        //     } else {
        //          // မှတ်တမ်းမရှိပါက default တန်ဖိုး ပြန်ပေး
        //         $results[] = [
        //             'set' => '--',
        //             'value' => '--',
        //             'open_time' => $time,
        //             'twod' => '--',
        //             'stock_datetime' => Carbon::now(SetIndexCrawlerService::TIMEZONE)->format('Y-m-d H:i:s'),
        //             'history_id' => null,
        //         ];
        //     }
        // }

        return response()->json([
            'status' => 'success',
            'data' => $results,
            'history_data' => $results,
            'server_time' => Carbon::now(SetIndexCrawlerService::TIMEZONE)->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function showLive()
    {
        $setIndexData = $this->crawlerService->fetchSetData();
        $twod = $this->crawlerService->calculateTwoDigit($setIndexData['set'], $setIndexData['value']);
        $currentTime = Carbon::now(SetIndexCrawlerService::TIMEZONE);

        $liveData = [
            'set' => $setIndexData['set'],
            'value' => $setIndexData['value'],
            'status' => $setIndexData['status'],
            'twod' => $twod,
            'time' => $currentTime->format('Y-m-d H:i:s'),
        ];

        $recordedResults = $this->getTodayRecordedResults($currentTime);
        $results = [];
        $currentDate = $currentTime->format('Y-m-d');
        $openTimes = $this->crawlerService->getOpenTimes();

        foreach ($recordedResults as $record) {
            $results[] = [
                'set' => $record['set'],
                'value' => $record['value'],
                // open_time ကို H:i:s format သို့ ပြောင်းလဲခြင်း
                'open_time' => Carbon::createFromFormat('H:i', $record['open_time'])->format('H:i:s'),
                'twod' => $record['twod'],
            ];
        }

        return response()->json([
            'status' => 'success',
            'live_data' => $liveData,
            'result' => $results,
        ]);
    }


    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $openTime = $this->crawlerService->getCurrentOpenTime();

        if (!$openTime) {
            return response()->json([
                'status' => 'error',
                'message' => 'Not within an official open time. Data was not saved.',
            ], 403);
        }

        $setIndexData = $this->crawlerService->fetchSetData();
        $twod = $this->crawlerService->calculateTwoDigit($setIndexData['set'], $setIndexData['value']);
        $currentTime = Carbon::now(SetIndexCrawlerService::TIMEZONE);

        // ဖွင့်ချိန်အတွက် မှတ်တမ်းရှိမရှိ စစ်ဆေးခြင်း
        $existingRecord = Result::where('open_time', $openTime)
            ->whereDate('recorded_at', $currentTime->format('Y-m-d'))
            ->first();

        if ($existingRecord) {
            return response()->json([
                'status' => 'info',
                'message' => 'Result for this open time is already recorded.',
                'data' => $existingRecord,
            ]);
        }

        $result = Result::create([
            'set' => $setIndexData['set'],
            'value' => $setIndexData['value'],
            'number' => $twod, // 'number' ကို 'twod' လို့ နာမည်ပြောင်းတာ ပိုကောင်းနိုင်သည်
            'status' => $setIndexData['status'],
            'recorded_at' => $currentTime,
            'open_time' => $openTime,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Result recorded successfully.',
            'data' => $result,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id, Result $result)
    {
        return response()->json([

            'status' => 'success',
            'history_record' => [
                'id' => $result->id,
                'set' => $result->set,
                'value' => $result->value,
                'twod' => $result->number,
                'open_time' => $result->open_time,
                'recorded_at' => $result->recorded_at->format('Y-m-d H:i:s'),
                'status' => $result->status,
            ],
        ]);
    }



    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id, Result $result)
    {
        $request->validate([
            'set' => 'required|string|max:20',
            'value' => 'required|string|max:20',
            'number' => 'required|string|digits:2',
            'status' => 'nullable|string|max:50',
            'open_time' => 'required|in:12:00,12:01,16:00,16:30',
        ]);

        $result->update($request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'Result updated successfully.',
            'data' => $result,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id, Result $result)
    {
        $result->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Result deleted successfully.',
        ]);
    }

    public function calendarView(Request $request)
    {
        $timezone = SetIndexCrawlerService::TIMEZONE;

        // Start Date, End Date ယူခြင်း (Default: လက်ရှိလ)
        $startDate = Carbon::parse($request->get('start_date', Carbon::now($timezone)->startOfMonth()))->startOfDay();
        $endDate = Carbon::parse($request->get('end_date', Carbon::now($timezone)->endOfMonth()))->startOfDay();

        $dates = [];
        $currentDate = $startDate->copy();
        // 12:00 (နံနက်ပိတ်) နဲ့ 16:00 (နေ့လယ်ပိတ်) ကိုသာ ပြသရန်
        $displayTimes = ['12:00', '16:00'];

        // Date Range အတွင်းရှိ Database Results အားလုံးကို တစ်ခါတည်း Query ဆွဲခြင်း
        $records = Result::whereBetween('recorded_at', [$startDate, $endDate->endOfDay()])
                        ->get()
                        ->groupBy(fn ($item) => Carbon::parse($item->recorded_at)->format('Y-m-d'));

        while ($currentDate->lte($endDate)) {
            $dateString = $currentDate->format('Y-m-d');
            $isClosed = $this->crawlerService->isMarketClosed($currentDate); // Holiday Check

            $dateEntry = [
                'date' => $dateString,
                'is_closed' => $isClosed,
                'slots' => [],
            ];

            if (!$isClosed) {
                // ဖွင့်ရက်ဆိုရင် 12:00 နဲ့ 16:00 slot တွေကို ထည့်သွင်းမယ်
                $todayRecords = $records->get($dateString, collect());

                foreach ($displayTimes as $time) {
                    // 12:00 အတွက် 12:00 သို့မဟုတ် 12:01 ရှိမရှိ စစ်ဆေး
                    // 16:00 အတွက် 16:00 သို့မဟုတ် 16:30 ရှိမရှိ စစ်ဆေး

                    $resultRecord = $todayRecords->first(function($record) use ($time) {
                        if ($time === '12:00') {
                            return in_array($record->open_time, ['12:00', '12:01']);
                        }
                        if ($time === '16:00') {
                            return in_array($record->open_time, ['16:00', '16:30']);
                        }
                        return false;
                    });

                    $dateEntry['slots'][] = [
                        'time' => $time,
                        'twod' => $resultRecord ? $resultRecord->number : '--', // 2D ရလဒ် ထည့်သွင်း
                    ];
                }
            }

            $dates[] = $dateEntry;
            $currentDate->addDay();
        }

        return response()->json([
            'status' => 'success',
            'calendar_view' => $dates,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
        ]);
    }
}
