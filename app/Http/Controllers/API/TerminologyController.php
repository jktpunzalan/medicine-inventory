<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\TerminologyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TerminologyController extends Controller
{
    public function __construct(private TerminologyService $terminologyService)
    {
    }

    public function contextTerms(string $context, Request $request): JsonResponse
    {
        try {
            $query = $request->query('q');
            $limit = $request->integer('limit');

            $result = $this->terminologyService->getContextTerms($context, $query, $limit);

            return response()->json($result);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 404);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to fetch context terms',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
