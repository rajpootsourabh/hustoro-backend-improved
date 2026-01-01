<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Http\Resources\Json\JsonResource;

trait ApiResponse
{
    /**
     * Success response method.
     */
    protected function successResponse($data = null, string $message = '', int $status = 200): JsonResponse
    {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        // If data is a ResourceCollection, let Laravel handle the pagination format
        if ($data instanceof ResourceCollection) {
            $response = $this->formatResourceCollectionResponse($data, $response);
        }
        // If data is a paginator instance (not wrapped in ResourceCollection)
        elseif ($data instanceof AbstractPaginator) {
            $response = $this->formatPaginatedResponse($data, $response);
        }
        // If data is a JsonResource, convert it to array
        elseif ($data instanceof JsonResource) {
            $response['data'] = $data->toArray(request());
        }

        // Add timestamp and code
        $response['timestamp'] = now()->toIso8601String();
        $response['code'] = $status;

        return response()->json($response, $status);
    }

    /**
     * Format ResourceCollection response (standard Laravel format)
     */
    private function formatResourceCollectionResponse(ResourceCollection $collection, array $response): array
    {
        // Get the response data with proper formatting
        $data = $collection->response()->getData(true);

        // Merge the data into our response format
        if (isset($data['data'])) {
            $response['data'] = $data['data'];
        }

        // Add meta if exists
        if (isset($data['meta'])) {
            $response['meta'] = $data['meta'];
        }

        // Add links if exists
        if (isset($data['links'])) {
            $response['links'] = $data['links'];
        }

        return $response;
    }

    /**
     * Format paginated response for non-ResourceCollection paginators
     */
    private function formatPaginatedResponse($paginator, array $response): array
    {
        $response['data'] = $paginator->items();
        $response['meta'] = [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
        ];
        $response['links'] = [
            'first' => $paginator->url(1),
            'last' => $paginator->url($paginator->lastPage()),
            'prev' => $paginator->previousPageUrl(),
            'next' => $paginator->nextPageUrl(),
        ];

        return $response;
    }

    /**
     * Error response method.
     */
    protected function errorResponse(string $message = '', int $status = 400, $errors = null): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
            'timestamp' => now()->toIso8601String(),
            'code' => $status,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $status);
    }

    /**
     * Validation error response method.
     */
    protected function validationErrorResponse(array $errors, string $message = 'Validation failed'): JsonResponse
    {
        return $this->errorResponse($message, 422, $errors);
    }

    /**
     * Not found response method.
     */
    protected function notFoundResponse(string $message = 'Resource not found'): JsonResponse
    {
        return $this->errorResponse($message, 404);
    }

    /**
     * Unauthorized response method.
     */
    protected function unauthorizedResponse(string $message = 'Unauthorized'): JsonResponse
    {
        return $this->errorResponse($message, 401);
    }

    /**
     * Forbidden response method.
     */
    protected function forbiddenResponse(string $message = 'Forbidden'): JsonResponse
    {
        return $this->errorResponse($message, 403);
    }

    /**
     * Conflict error response (for duplicate data)
     */
    protected function conflictErrorResponse(string $message = 'Resource already exists'): JsonResponse
    {
        return $this->errorResponse($message, 409);
    }

    /**
     * Created response (201)
     */
    protected function createdResponse($data = null, string $message = 'Resource created successfully'): JsonResponse
    {
        return $this->successResponse($data, $message, 201);
    }

    /**
     * No content response (204)
     */
    protected function noContentResponse(string $message = 'No content'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'timestamp' => now()->toIso8601String(),
            'code' => 204,
        ], 204);
    }
}
