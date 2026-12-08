<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\backend\MarketingRepresentative;
use Illuminate\Http\Request;
use App\Models\backend\User;
use Illuminate\Support\Facades\Hash;

class MrAuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $loginField = filter_var(
            $request->login,
            FILTER_VALIDATE_EMAIL
        ) ? 'email' : 'phone';

        $user = User::where($loginField, $request->login)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'The provided credentials do not match our records.',
            ], 401);
        }

        // User status check
        if (!$user->status) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is inactive. Please contact the administrator.',
            ], 403);
        }

        // MR profile check
        $mr = $user->marketingRepresentative()
            ->with($this->mrRelations())
            ->first();

        if (!$mr) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized as a Marketing Representative.',
            ], 403);
        }

        // MR status check
        if (!$mr->status) {
            return response()->json([
                'success' => false,
                'message' => 'Your Marketing Representative account is inactive.',
            ], 403);
        }

        // Password check
        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'The provided credentials do not match our records.',
            ], 401);
        }

        // Create Sanctum token
        $token = $user->createToken('mr-mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',

            'token' => $token,
            'token_type' => 'Bearer',
            'location_distance_meters' => mr_location_distance(),

            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'username' => $user->username,
            ],

            'marketing_representative' => $this->formatMrPayload($mr),
        ], 200);
    }

    public function profile(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $representative = MarketingRepresentative::with($this->mrRelations())
            ->where('user_id', $user->id)
            ->first();

        if (!$representative) {
            return response()->json([
                'success' => false,
                'message' => 'Marketing representative profile not found.',
            ], 404);
        }

        $mrPayload = $this->formatMrPayload($representative);

        return response()->json([
            'success' => true,
            'message' => 'Profile retrieved successfully.',
            'data' => [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'employee_id' => $representative->employee_id,
                'organization' => $representative->organization,
                'branch' => $mrPayload['branch'],
                'upazila' => $mrPayload['upazila'],
                'district' => $mrPayload['district'],
                'division' => $mrPayload['division'],
                'assigned_upazila_ids' => $mrPayload['assigned_upazila_ids'],
                'territories' => $mrPayload['territories'],
                'address' => $representative->address,
                'status' => $representative->status,
                'location_distance_meters' => mr_location_distance(),
            ],
        ]);
    }

    public function updateCredentials(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $request->validate([
            'email' => [
                'sometimes',
                'nullable',
                'email',
                'unique:users,email,' . $user->id,
            ],

            'phone' => [
                'sometimes',
                'nullable',
                'string',
                'unique:users,phone,' . $user->id,
            ],

            'current_password' => [
                'required_with:new_password',
                'nullable',
                'string',
            ],

            'new_password' => [
                'required_with:current_password',
                'nullable',
                'string',
                'min:6',
                'confirmed',
            ],
        ]);

        // Password Change

        if ($request->filled('new_password')) {

            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Current password is incorrect.',
                ], 422);
            }

            $user->password = Hash::make($request->new_password);

            // Revoke ALL existing Sanctum tokens.
            $user->tokens()->delete();
        }

        // Email / Phone Update

        if ($request->has('email')) {
            $user->email = $request->email;
        }

        if ($request->has('phone')) {
            $user->phone = $request->phone;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Credentials updated successfully. Please login again.',
        ], 200);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        $mr = $user->marketingRepresentative()
            ->with($this->mrRelations())
            ->first();

        return response()->json([
            'success' => true,

            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'username' => $user->username,
            ],

            'marketing_representative' => $mr ? $this->formatMrPayload($mr) : null,
        ], 200);
    }

    private function mrRelations(): array
    {
        return [
            'branch',
            'upazila.upazila_district.district_division',
            'district.district_division',
            'division',
            'territories.upazila.upazila_district.district_division',
            'territories.district.district_division',
            'territories.division',
        ];
    }

    private function formatMrPayload(MarketingRepresentative $mr): array
    {
        $territories = $mr->territories->map(function ($t) {
            $upazila  = $t->upazila;
            $district = $t->district ?? $upazila?->upazila_district;
            $division = $t->division ?? $district?->district_division;

            return [
                'upazila_id'      => $t->upazila_id ? (int) $t->upazila_id : null,
                'upazila_name'    => $upazila?->upazila_name ?? '',
                'upazila_bn_name' => $upazila?->upazila_bn_name ?? '',
                'district_id'     => $district?->district_id ? (int) $district->district_id : ($t->district_id ? (int) $t->district_id : null),
                'district_name'   => $district?->district_name ?? '',
                'division_id'     => $division?->id ? (int) $division->id : ($t->division_id ? (int) $t->division_id : null),
                'division_name'   => $division?->name ?? ($division?->bn_name ?? ''),
            ];
        })->values();

        if ($mr->upazila_id && !$territories->contains('upazila_id', (int) $mr->upazila_id)) {
            $upazila  = $mr->upazila;
            $district = $mr->district ?? $upazila?->upazila_district;
            $division = $mr->division ?? $district?->district_division;

            $territories->prepend([
                'upazila_id'      => (int) $mr->upazila_id,
                'upazila_name'    => $upazila?->upazila_name ?? '',
                'upazila_bn_name' => $upazila?->upazila_bn_name ?? '',
                'district_id'     => $district?->district_id ? (int) $district->district_id : ($mr->district_id ? (int) $mr->district_id : null),
                'district_name'   => $district?->district_name ?? '',
                'division_id'     => $division?->id ? (int) $division->id : ($mr->division_id ? (int) $mr->division_id : null),
                'division_name'   => $division?->name ?? ($division?->bn_name ?? ''),
            ]);
        }

        $territories = $territories
            ->filter(fn ($t) => !empty($t['upazila_id']))
            ->unique('upazila_id')
            ->sortBy('upazila_name')
            ->values();

        return [
            'id' => $mr->id,
            'employee_id' => $mr->employee_id,
            'organization' => $mr->organization,

            'branch' => $mr->branch ? [
                'id' => $mr->branch->id,
                'name' => $mr->branch->name,
            ] : null,

            'upazila' => $mr->upazila ? [
                'id' => $mr->upazila_id,
                'name' => $mr->upazila?->upazila_name,
            ] : null,

            'district' => $mr->district ? [
                'id' => $mr->district_id,
                'name' => $mr->district?->district_name,
            ] : null,

            'division' => $mr->division ? [
                'id' => $mr->division_id,
                'name' => $mr->division?->name,
            ] : null,

            'assigned_upazila_ids' => $territories->pluck('upazila_id')->values()->all(),
            'territories' => $territories->all(),
            'status' => (bool) $mr->status,
            'location_distance_meters' => mr_location_distance(),
        ];
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        // Current token delete
        $user->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout successful.',
        ], 200);
    }
}
