<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subcategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubcategoryController extends Controller
{
    /**
     * Return the authenticated user's subcategories (optionally filtered by category_id).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Subcategory::with('category')
            ->where('user_id', auth()->id())
            ->active();

        if ($request->has('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

    /**
     * Return the authenticated user's archived subcategories.
     */
    public function archived(): JsonResponse
    {
        return response()->json(
            Subcategory::with('category')
                ->where('user_id', auth()->id())
                ->archived()
                ->orderBy('created_at', 'desc')
                ->get()
        );
    }

    /**
     * Create a new subcategory for the authenticated user.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => [
                'required',
                'string',
                'max:255',
                // Name must be unique per user + category combination
                Rule::unique('subcategories')
                    ->where('user_id', auth()->id())
                    ->where('category_id', $request->input('category_id')),
            ],
        ], [
            'name.unique' => 'You already have a subcategory with this name in this category.',
        ]);

        $validated['user_id'] = auth()->id();

        $subcategory = Subcategory::create($validated);
        $subcategory->load('category');

        return response()->json($subcategory, 201);
    }

    /**
     * Show a specific subcategory with its category and tasks.
     */
    public function show(Subcategory $subcategory): JsonResponse
    {
        if ($subcategory->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $subcategory->load(['category', 'tasks']);

        return response()->json($subcategory);
    }

    /**
     * Update a subcategory's name.
     */
    public function update(Request $request, Subcategory $subcategory): JsonResponse
    {
        if ($subcategory->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('subcategories')
                    ->where('user_id', auth()->id())
                    ->where('category_id', $subcategory->category_id)
                    ->ignore($subcategory->id),
            ],
        ], [
            'name.unique' => 'You already have a subcategory with this name in this category.',
        ]);

        $subcategory->update($validated);

        return response()->json($subcategory);
    }

    /**
     * Archive a subcategory (soft-disable without deleting).
     */
    public function archive(Subcategory $subcategory): JsonResponse
    {
        if ($subcategory->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $subcategory->update(['archived' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Subcategory archived successfully.',
        ]);
    }

    /**
     * Restore a previously archived subcategory.
     */
    public function restore(Subcategory $subcategory): JsonResponse
    {
        if ($subcategory->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $subcategory->update(['archived' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Subcategory restored successfully.',
        ]);
    }

    /**
     * Permanently delete a subcategory and all its associated tasks (CASCADE).
     */
    public function destroy(Subcategory $subcategory): JsonResponse
    {
        if ($subcategory->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $tasksCount = $subcategory->tasks()->count();

        $subcategory->delete();

        return response()->json([
            'success' => true,
            'message' => "Subcategory and {$tasksCount} associated task(s) permanently deleted.",
        ]);
    }
}
