<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\MrLocation;
use App\Models\backend\WebsiteSetting;
use Illuminate\Http\Request;

class MrLocationController extends Controller
{
    public function map(Request $request)
    {
        $mrs = MarketingRepresentative::with('user')
            ->whereHas('user')
            ->get();

        $location = null;
        $totalDistanceMeters = 0.0;
        $distance = mr_location_distance();

        if ($request->filled('user_id') && $request->filled('date')) {
            $location = MrLocation::where('user_id', $request->user_id)
                ->whereDate('date', $request->date)
                ->first();

            if ($location) {
                $latitudes  = is_array($location->latitude) ? $location->latitude : [$location->latitude];
                $longitudes = is_array($location->longitude) ? $location->longitude : [$location->longitude];

                $prevLat = null;
                $prevLng = null;

                foreach ($latitudes as $index => $lat) {
                    if (!isset($longitudes[$index])) {
                        continue;
                    }
                    $curLat = (float) $lat;
                    $curLng = (float) $longitudes[$index];

                    if ($prevLat !== null && $prevLng !== null) {
                        $totalDistanceMeters += geo_distance_meters($prevLat, $prevLng, $curLat, $curLng);
                    }

                    $prevLat = $curLat;
                    $prevLng = $curLng;
                }
            }
        }

        return view('backend.modules.locations.map', compact(
            'mrs',
            'location',
            'distance',
            'totalDistanceMeters'
        ));
    }

    /**
     * Update global MR location tracking distance (in meters) stored in website_settings.
     */
    public function updateDistance(Request $request)
    {
        $data = $request->validate([
            'location_distance' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        $distance = (int) $data['location_distance'];

        $setting = WebsiteSetting::query()->first();
        if ($setting) {
            $setting->location_distance = $distance;
            $setting->save();
        } else {
            WebsiteSetting::create([
                'location_distance' => $distance,
            ]);
        }

        forget_mr_location_distance();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'                => true,
                'msg'               => "Global tracking distance updated to {$distance} meters.",
                'location_distance' => $distance,
            ]);
        }

        return back()->with('success', "Global tracking distance updated to {$distance} meters.");
    }
}
