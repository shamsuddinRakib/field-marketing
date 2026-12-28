<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\backend\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;


class ExpenseCategoryController extends Controller
{
    public function index()
    {
        $categories = ExpenseCategory::where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get([
                'id',
                'name',
                'slug',
                'requires_location',
                'requires_attachment',
                'is_active',
            ])
            ->map(function ($cat) {
                return [
                    'id'                  => $cat->id,
                    'name'                => $cat->name,
                    'slug'                => $cat->slug,
                    'requires_location'   => (bool) ($cat->requires_location ?? false),
                    'requires_attachment' => (bool) ($cat->requires_attachment ?? false),
                    'is_active'           => (bool) $cat->is_active,
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Expense categories retrieved successfully.',
            'data' => $categories,
        ], 200);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'                => ['required', 'string', 'max:255', 'unique:expense_categories,name'],
            'slug'                => ['nullable', 'string', 'max:255', 'unique:expense_categories,slug'],
            'requires_location'   => ['nullable', 'boolean'],
            'requires_attachment' => ['nullable', 'boolean'],
            'is_active'           => ['required', 'boolean'],
        ]);

        $category = ExpenseCategory::create([
            'name'                => $request->name,
            'slug'                => $request->slug ?: Str::slug($request->name),
            'requires_location'   => !empty($request->requires_location) ? 1 : 0,
            'requires_attachment' => !empty($request->requires_attachment) ? 1 : 0,
            'is_active'           => $request->is_active,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Expense category created successfully.',
            'data' => $category,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $category = ExpenseCategory::findOrFail($id);

        $request->validate([
            'name'              => ['required', 'string', 'max:255', 'unique:expense_categories,name,' . $id],
            'slug'              => ['nullable', 'string', 'max:255', 'unique:expense_categories,slug,' . $id],
            'requires_location' => ['nullable', 'boolean'],
            'is_active'         => ['required', 'boolean'],
        ]);

        $category->update([
            'name'              => $request->name,
            'slug'              => $request->slug ?: Str::slug($request->name),
            'requires_location' => !empty($request->requires_location) ? 1 : 0,
            'is_active'         => $request->is_active,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Expense category updated successfully.',
            'data' => $category,
        ], 200);
    }

    public function destroy($id)
    {
        $category = ExpenseCategory::findOrFail($id);

        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Expense category deleted successfully.',
        ], 200);
    }
}
