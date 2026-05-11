<?php

namespace App\Http\Controllers;

use App\Domain\Kernel\Contracts\ConversionServiceInterface;
use App\Http\Requests\StoreConversionRequest;
use Illuminate\Http\JsonResponse;

class ConversionsController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['message' => 'Conversions module ready']);
    }

    public function store(StoreConversionRequest $request, ConversionServiceInterface $service): JsonResponse
    {
        $payload = $request->validated();
        $result = $service->convertProductQuantity(
            $payload['product_code'],
            (float) $payload['quantity'],
            $payload['from_unit'],
            $payload['to_unit']
        );

        return response()->json($result, 202);
    }
}
