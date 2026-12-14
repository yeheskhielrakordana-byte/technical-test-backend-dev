<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourierRequest;
use App\Http\Requests\UpdateCourierRequest;
use App\Http\Resources\CourierResource;
use App\Models\Courier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class CourierController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $requestedPerPage = $request->integer('per_page', Courier::DEFAULT_PER_PAGE);
        $perPage = max(1, min($requestedPerPage, Courier::MAX_PER_PAGE));

        $couriers = Courier::query()
            ->search($request->string('search')->toString())
            ->filterLevel($request->input('level'))
            ->sortBy(
                $request->string('sort_by')->toString() ?: null,
                $request->string('sort_dir')->toString() ?: 'asc'
            )
            ->paginate($perPage)
            ->withQueryString();

        return CourierResource::collection($couriers);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCourierRequest $request): JsonResponse
    {
        $courier = Courier::query()->create($request->validated());

        return (new CourierResource($courier->refresh()))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(Courier $courier): CourierResource
    {
        return new CourierResource($courier);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCourierRequest $request, Courier $courier): CourierResource
    {
        $courier->update($request->validated());

        return new CourierResource($courier->refresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Courier $courier): JsonResponse
    {
        $courier->delete();

        return response()->json([
            'message' => 'Courier deleted successfully.',
        ], Response::HTTP_OK);
    }
}
