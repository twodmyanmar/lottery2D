<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Result;
use Illuminate\Http\Request;
use Carbon\Carbon;

class YesterdayController extends Controller
{
    public function yesterday()
    {
        $yesterday = Carbon::yesterday()->toDateString();

        $result = Result::whereDate('recorded_at', $yesterday)
                        ->whereIn('open_time', ['12:00:00', '16:00:00'])
                        ->orderBy('open_time', 'asc')
                        ->get([
                            'open_time',
                            'number',
                            'set',
                            'value',
                            'recorded_at'
                        ]);
        if ($result->isEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'No results found for yesterday.',
                'data' => []
            ]);
        }
        $formattedData = $result->map(function ($result) {
            return [
                'open_time' => substr($result->open_time, 0, 5), // '12:00:00' -> '12:00'
                'number' => $result->number,
                'set' => $result->set,
                'value' => $result->value,
                'recorded_at' => Carbon::parse($result->recorded_at)->format('Y-m-d'),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Yesterday results fetched successfully.',
            'data' => $formattedData,
        ]);
    }
}
