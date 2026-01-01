<?php
// app/Http/Middleware/CompanyScopeMiddleware.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CompanyScopeMiddleware
{
    /**
     * Handle an incoming request
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        // Platform admin can access all companies
        if ($user->isPlatformSuperAdmin()) {
            return $next($request);
        }

        // Get company ID from various sources
        $companyId = $this->getCompanyId($request, $user);

        // Ensure user can access this company
        if ($companyId && !$this->userCanAccessCompany($user, $companyId)) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot access data from this company',
                'timestamp' => now()->toISOString(),
                'code' => 403
            ], 403);
        }

        // Set company ID for current request
        if ($companyId) {
            $request->merge(['_current_company_id' => $companyId]);
        }

        return $next($request);
    }

    /**
     * Get company ID from request or user
     */
    private function getCompanyId(Request $request, $user): ?int
    {
        // Check request parameters
        if ($request->has('company_id')) {
            return (int) $request->input('company_id');
        }

        // Check header
        if ($request->header('X-Company-ID')) {
            return (int) $request->header('X-Company-ID');
        }

        // Use user's company ID
        return $user->company_id;
    }

    /**
     * Check if user can access company
     */
    private function userCanAccessCompany($user, int $companyId): bool
    {
        // Platform admin can access all
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // For other users, check if it's their company
        return $user->company_id == $companyId;
    }
}
