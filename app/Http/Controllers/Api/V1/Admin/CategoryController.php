<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(protected ResourceController $resources) {}

    public function index(Request $request): JsonResponse
    {
        return $this->resources->index($request, 'categories');
    }

    public function store(Request $request): JsonResponse
    {
        return $this->resources->store($request, 'categories');
    }

    public function show(Request $request, $id): JsonResponse
    {
        return $this->resources->show($request, 'categories', $id);
    }

    public function update(Request $request, $id): JsonResponse
    {
        return $this->resources->update($request, 'categories', $id);
    }

    public function destroy(Request $request, $id): JsonResponse
    {
        return $this->resources->destroy($request, 'categories', $id);
    }
}
