<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminResourceRequest;
use App\Services\MasterDataService;
use App\Support\ApiResponse;
use App\Support\MasterDataRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function __construct(protected MasterDataService $service)
    {
    }

    public function index(string $resource, Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->list($resource, $request->all()));
    }

    public function show(string $resource, int $id): JsonResponse
    {
        $model = MasterDataRegistry::get($resource)['model'];

        return ApiResponse::success($model::findOrFail($id));
    }

    public function store(AdminResourceRequest $request, string $resource): JsonResponse
    {
        $record = $this->service->create($resource, $request->validated(), $request->file('image'));

        return ApiResponse::success($record, 'Record created successfully.', status: 201);
    }

    public function update(AdminResourceRequest $request, string $resource, int $id): JsonResponse
    {
        $model = MasterDataRegistry::get($resource)['model'];
        $record = $model::findOrFail($id);

        $this->service->update($resource, $record, $request->validated(), $request->file('image'));

        return ApiResponse::success($record->fresh(), 'Record updated successfully.');
    }

    public function destroy(string $resource, int $id): JsonResponse
    {
        $model = MasterDataRegistry::get($resource)['model'];
        $record = $model::findOrFail($id);

        $this->service->deactivate($record);

        return ApiResponse::success($record->fresh(), 'Record deactivated. Transaction history was preserved.');
    }
}
