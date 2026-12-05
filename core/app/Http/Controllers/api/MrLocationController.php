<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MrLocationResource;
use App\Models\backend\MrLocation;
use Illuminate\Http\Request;

class MrLocationController extends Controller
{
    // public function index(Request $request)
    // {
    //     $request->validate([
    //         'date' => ['nullable', 'date'],
    //     ]);

    //     $query = MrLocation::where('user_id', auth()->id());

    //     if ($request->filled('date')) {
    //         $query->whereDate('date', $request->date);
    //     }

    //     $locations = $query
    //         ->latest('date')
    //         ->get();

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Location data fetched successfully.',
    //         'data' => $locations,
    //     ]);
    // }

    public function indexMain(Request $request)
    {
        $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $query = MrLocation::where('user_id', auth()->id());

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }

        $locations = $query
            ->latest('date')
            ->get()
            ->map(function ($item) {

                $latitudes = is_array($item->latitude)
                    ? $item->latitude
                    : [$item->latitude];

                $longitudes = is_array($item->longitude)
                    ? $item->longitude
                    : [$item->longitude];

                $location = [];

                foreach ($latitudes as $index => $latitude) {
                    if (isset($longitudes[$index])) {
                        $location[] = [
                            'latitude' => (string) $latitude,
                            'longitude' => (string) $longitudes[$index],
                        ];
                    }
                }

                return [
                    'id' => $item->id,
                    'user_id' => $item->user_id,
                    'date' => $item->date,
                    'location' => $location,
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Location data fetched successfully.',
            'data' => $locations,
        ]);
    }


    public function index(Request $request)
    {
        $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $query = MrLocation::where('user_id', auth()->id());

        if ($request->filled('date')) {
            // Convert incoming ISO datetime to Bangladesh/app-local date.
            $filterDate = \Illuminate\Support\Carbon::parse(
                $request->input('date')
            )->setTimezone(config('app.timezone'))->toDateString();

            $query->whereDate('date', $filterDate);
        }

        $defaultDistance = mr_location_distance();

        $locations = $query
            ->orderByDesc('date')
            ->get();

        return response()->json([
            'success'                  => true,
            'message'                  => 'Location data fetched successfully.',
            'location_distance_meters' => $defaultDistance,
            'data'                     => MrLocationResource::collection($locations),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'latitude'  => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $userId      = auth()->id();
        $today       = now()->toDateString();
        $minDistance = mr_location_distance();
        $newLat      = (float) $request->latitude;
        $newLng      = (float) $request->longitude;

        $location = MrLocation::where('user_id', $userId)
            ->whereDate('date', $today)
            ->first();

        // Today's first location
        if (!$location) {
            $location = MrLocation::create([
                'user_id'   => $userId,
                'date'      => $today,
                'latitude'  => [$newLat],
                'longitude' => [$newLng],
                'distance'  => $minDistance,
            ]);

            return response()->json([
                'success'                  => true,
                'skipped'                  => false,
                'moved_meters'             => 0,
                'location_distance_meters' => $minDistance,
                'message'                  => 'Location tracked successfully.',
                'data'                     => new MrLocationResource($location),
            ], 201);
        }

        // Normalize existing coordinates
        $latitudes  = is_array($location->latitude) ? array_values($location->latitude) : [$location->latitude];
        $longitudes = is_array($location->longitude) ? array_values($location->longitude) : [$location->longitude];

        // Check distance only against the most recent saved coordinate (O(1))
        $movedMeters = null;
        $lastIndex   = min(count($latitudes), count($longitudes)) - 1;
        if ($lastIndex >= 0 && isset($latitudes[$lastIndex], $longitudes[$lastIndex])) {
            $movedMeters = geo_distance_meters(
                (float) $latitudes[$lastIndex],
                (float) $longitudes[$lastIndex],
                $newLat,
                $newLng
            );

            if ($movedMeters < $minDistance) {
                return response()->json([
                    'success'                  => true,
                    'skipped'                  => true,
                    'moved_meters'             => $movedMeters,
                    'location_distance_meters' => $minDistance,
                    'message'                  => "Movement ({$movedMeters}m) is below minimum {$minDistance}m interval.",
                    'data'                     => new MrLocationResource($location),
                ], 200);
            }
        }

        // Append new coordinate and record active distance interval
        $latitudes[]  = $newLat;
        $longitudes[] = $newLng;

        $location->update([
            'latitude'  => $latitudes,
            'longitude' => $longitudes,
            'distance'  => $minDistance,
        ]);

        return response()->json([
            'success'                  => true,
            'skipped'                  => false,
            'moved_meters'             => $movedMeters ?? 0,
            'location_distance_meters' => $minDistance,
            'message'                  => 'Location tracked successfully.',
            'data'                     => new MrLocationResource($location->fresh()),
        ], 200);
    }

    public function showMain($id)
    {
        $location = MrLocation::where('user_id', auth()->id())
            ->find($id);

        if (!$location) {
            return response()->json([
                'success' => false,
                'message' => 'Location not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Location fetched successfully.',
            'data' => $location,
        ]);
    }

    public function show($id)
    {
        $location = MrLocation::where('user_id', auth()->id())
            ->find($id);

        if (!$location) {
            return response()->json([
                'success' => false,
                'message' => 'Location not found.',
            ], 404);
        }

        return response()->json([
            'success'                  => true,
            'message'                  => 'Location fetched successfully.',
            'location_distance_meters' => mr_location_distance(),
            'data'                     => new MrLocationResource($location),
        ]);
    }
}
