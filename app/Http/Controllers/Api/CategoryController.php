<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    /**
     * Return all fixed categories (used to populate select/dropdown inputs).
     */
    public function index(): JsonResponse
    {
        return response()->json(Category::orderBy('order')->get());
    }
}
