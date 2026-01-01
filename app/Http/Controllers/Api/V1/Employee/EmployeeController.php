<?php

namespace App\Http\Controllers\Api\V1\Employee;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Api\V1\Employee\CreateEmployeeRequest;
use App\Http\Requests\Api\V1\Employee\UpdateEmployeeRequest;
use App\Http\Resources\Api\V1\Employee\EmployeeResource;
use App\Models\Employee;
use App\Services\Employee\EmployeeCreationService;
use App\Services\Employee\EmployeeHierarchyService;
use App\Services\Employee\EmployeeUpdateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Auth\Access\AuthorizationException;

class EmployeeController extends BaseController
{
    public function __construct(
        private EmployeeCreationService $employeeCreationService,
        private EmployeeUpdateService $employeeUpdateService,
        private EmployeeHierarchyService $employeeHierarchyService
    ) {}

    /**
     * Create a new employee (checking permissions via Gate)
     */
    public function createEmployee(CreateEmployeeRequest $request): JsonResponse
    {
        try {

            // Check permission using Gate - with better error handling
            if (!Gate::allows('create', Employee::class)) {
                throw new AuthorizationException('You do not have permission to create employees.');
            }

            $user = auth()->user();
            $companyId = $request->get('_current_company_id', $user->company_id);

            // Add company_id to validated data
            $data = $request->validated();
            $data['company_id'] = $companyId;

            // If manager is creating, set themselves as the manager by default
            if ($user->isManager() && $user->employee) {
                $data['manager_id'] = $user->employee->id;
            }

            $result = $this->employeeCreationService->createEmployee($data, $user);

            // Send invitation email
            $this->employeeCreationService->sendInvitationEmail($result['employee']);

            return $this->createdResponse(
                new EmployeeResource($result['employee']),
                'Employee created successfully with all details. Invitation email sent.'
            );
        } catch (AuthorizationException $e) {
            Log::warning('Authorization failed for employee creation', [
                'user_id' => auth()->id(),
                'user_role' => auth()->user()->getPrimaryRole(),
                'error' => $e->getMessage()
            ]);

            return $this->forbiddenResponse($e->getMessage());
        } catch (\Exception $e) {
            Log::error('Employee creation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id(),
                'user_role' => auth()->user()->getPrimaryRole()
            ]);

            return $this->errorResponse('Failed to create employee: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get employees list with role-based access control
     */
    public function getEmployeeList(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();

            // Use Gate policy for authorization
            if (!Gate::allows('viewAny', Employee::class)) {
                throw new AuthorizationException('You do not have permission to view employees.');
            }

            // Base query
            $query = Employee::query();

            // Apply company scope
            if (!$user->isPlatformSuperAdmin()) {
                $query->where('company_id', $user->company_id);
            }

            // Load relationships
            $query->with([
                'user.roles',
                'personalDetails',
                'jobDetails',
                'compensationDetails',
                'experienceDetails',
                'emergencyContacts',
                'legalDocuments',
                'manager'
            ]);

            // Apply data scope for non-company owners
            if (!$user->isCompanyOwner() && $user->employee) {
                if ($user->isManager()) {
                    // Manager can see team members
                    $accessibleEmployeeIds = $user->employee->getAccessibleEmployees()->pluck('id');
                    $query->whereIn('id', $accessibleEmployeeIds);
                } else {
                    // Employee can only see themselves
                    $query->where('id', $user->employee->id);
                }
            }

            // Search filter
            if ($request->has('search')) {
                $search = $request->get('search');
                $query->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('employee_code', 'like', "%{$search}%")
                        ->orWhere('personal_email', 'like', "%{$search}%");
                });
            }

            // Department filter
            if ($request->has('department')) {
                $department = $request->get('department');
                $query->whereHas('jobDetails', function ($q) use ($department) {
                    $q->where('department', $department);
                });
            }

            // Status filter
            if ($request->has('status')) {
                $query->where('status', $request->get('status'));
            }

            // Sort by
            $sortBy = $request->get('sort_by', 'createdon');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            // Include parameter for optional relationships
            $includes = explode(',', $request->get('include', ''));
            if (in_array('leave_balances', $includes)) {
                $query->with('leaveBalances.timeOffType');
            }
            if (in_array('team_members', $includes)) {
                $query->with('teamMembers.user.roles');
            }

            $perPage = $request->get('per_page', 15);
            $employees = $query->paginate($perPage);

            // Create a custom collection to add extra meta data
            $collection = EmployeeResource::collection($employees);

            // Add extra meta data
            $collection->additional([
                'meta' => array_merge(
                    $collection->additional['meta'] ?? [],
                    [
                        'can_create' => Gate::allows('create', Employee::class),
                        'user_role' => $user->getPrimaryRole(),
                        'filters_applied' => [
                            'search' => $request->get('search'),
                            'department' => $request->get('department'),
                            'status' => $request->get('status'),
                            'sort_by' => $sortBy,
                            'sort_order' => $sortOrder,
                            'includes' => $includes,
                        ]
                    ]
                )
            ]);

            return $this->successResponse(
                $collection,
                'Employees retrieved successfully'
            );
        } catch (AuthorizationException $e) {
            Log::warning('Authorization failed for employee list', [
                'user_id' => auth()->id(),
                'user_role' => auth()->user()->getPrimaryRole(),
                'error' => $e->getMessage()
            ]);

            return $this->forbiddenResponse($e->getMessage());
        } catch (\Exception $e) {
            Log::error('Failed to retrieve employees', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
                'user_id' => auth()->id()
            ]);

            return $this->errorResponse('Failed to retrieve employees.', 500);
        }
    }

    /**
     * Get employee details by ID with role-based access control
     */
    public function getEmployeeById(Employee $employee): JsonResponse
    {
        try {
            // Authorization already handled by route middleware

            $employee->load([
                'user.roles',
                'personalDetails',
                'jobDetails',
                'compensationDetails',
                'experienceDetails',
                'emergencyContacts',
                'legalDocuments',
                'leaveBalances.timeOffType',
                'manager.user.roles',
                'teamMembers.user.roles'
            ]);

            return $this->successResponse(
                new EmployeeResource($employee),
                'Employee retrieved successfully'
            );
        } catch (AuthorizationException $e) {
            Log::warning('Authorization failed for employee details', [
                'user_id' => auth()->id(),
                'user_role' => auth()->user()->getPrimaryRole(),
                'employee_id' => $employee->id,
                'error' => $e->getMessage()
            ]);

            return $this->forbiddenResponse($e->getMessage());
        } catch (\Exception $e) {
            Log::error('Failed to retrieve employee', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'employee_id' => $employee->id,
                'user_id' => auth()->id()
            ]);

            return $this->notFoundResponse('Employee not found: ' . $e->getMessage());
        }
    }

    /**
     * Update employee details
     */
    public function updateEmployeeDetails(UpdateEmployeeRequest $request, Employee $employee): JsonResponse
    {
        try {
            // Check permission using Gate
            if (!Gate::allows('update', $employee)) {
                throw new AuthorizationException('You do not have permission to update this employee.');
            }

            $data = $request->validated();
            $user = auth()->user(); // Get the current user

            // Call the update service with all required parameters
            $result = $this->employeeUpdateService->updateEmployee($employee, $data, $user);

            // The result contains 'employee', 'success', 'changes', and 'message'
            $updatedEmployee = $result['employee'];

            return $this->successResponse(
                new EmployeeResource($updatedEmployee),
                $result['message'] // Use the message from the service
            );
        } catch (AuthorizationException $e) {
            Log::warning('Authorization failed for employee update', [
                'user_id' => auth()->id(),
                'user_role' => auth()->user()->getPrimaryRole(),
                'employee_id' => $employee->id,
                'error' => $e->getMessage()
            ]);

            return $this->forbiddenResponse($e->getMessage());
        } catch (\Exception $e) {
            Log::error('Failed to update employee', [
                'error' => $e->getMessage(),
                'employee_id' => $employee->id,
                'user_id' => auth()->id()
            ]);

            return $this->errorResponse('Failed to update employee: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get team members (for managers)
     */
    public function teamMembers(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();

            // Check permission using Gate
            if (!Gate::allows('viewTeam', $user)) {
                throw new AuthorizationException('You do not have permission to view team members.');
            }

            $employee = $user->employee;
            if (!$employee) {
                return $this->forbiddenResponse('User does not have an employee record.');
            }

            $teamMembers = $employee->getAccessibleEmployees()
                ->with(['user.roles', 'personalDetails', 'jobDetails'])
                ->paginate($request->get('per_page', 15));

            return $this->successResponse(
                EmployeeResource::collection($teamMembers),
                'Team members retrieved successfully'
            );
        } catch (AuthorizationException $e) {
            Log::warning('Authorization failed for team members', [
                'user_id' => auth()->id(),
                'user_role' => auth()->user()->getPrimaryRole(),
                'error' => $e->getMessage()
            ]);

            return $this->forbiddenResponse($e->getMessage());
        } catch (\Exception $e) {
            Log::error('Failed to retrieve team members', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->errorResponse('Failed to retrieve team members.', 500);
        }
    }


    /**
     * Get reporting hierarchy - direct and indirect reports
     */
    // GET /team/hierarchy?max_depth=2&direct_reports_only=false&include_details=true
    public function reportingHierarchy(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            Gate::authorize('viewTeamHierarchy');

            // Get parameters from request
            $maxDepth = $request->integer('max_depth', 0) ?: null; // 0 means unlimited
            $directReportsOnly = $request->boolean('direct_reports_only', false);
            $includeDetails = $request->boolean('include_details', true);

            // Optional: limit depth for performance
            if ($maxDepth === null) {
                $maxDepth = 10; // Default safety limit if not specified
            }

            $hierarchy = $this->employeeHierarchyService->getReportingHierarchy(
                $user->employee,
                $maxDepth,
                $directReportsOnly,
                $includeDetails
            );

            return $this->successResponse($hierarchy, 'Reporting hierarchy retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Failed to retrieve reporting hierarchy', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->errorResponse('Failed to retrieve reporting hierarchy.', 500);
        }
    }

    /**
     * Get organization chart with optional depth limit
     */
    // GET /team/organization-chart?max_depth=4
    public function organizationChart(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            Gate::authorize('viewTeamChart');

            $maxDepth = $request->integer('max_depth', 0) ?: null;
            $includeDetails = $request->boolean('include_details', true);

            // Safety limit
            if ($maxDepth === null) {
                $maxDepth = 5; // Default limit for charts (for performance)
            } elseif ($maxDepth > 10) {
                $maxDepth = 10; // Hard cap
            }

            $chartData = $this->employeeHierarchyService->getOrganizationChart(
                $user->employee,
                $maxDepth,
                $includeDetails
            );

            return $this->successResponse($chartData, 'Organization chart retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Failed to retrieve organization chart', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->errorResponse('Failed to retrieve organization chart.', 500);
        }
    }

    /**
     * Delete employee
     */
    // public function deleteEmployeeRecord(Employee $employee): JsonResponse
    // {
    //     try {
    //         Log::info('Employee delete requested', [
    //             'user_id' => auth()->id(),
    //             'user_role' => auth()->user()->getPrimaryRole(),
    //             'employee_id' => $employee->id
    //         ]);

    //         $user = auth()->user();

    //         // Check permission using Gate
    //         if (!Gate::allows('delete', $employee)) {
    //             throw new AuthorizationException('You do not have permission to delete this employee.');
    //         }

    //         if ($user->isCompanyOwner() && $employee->company_id !== $user->company_id) {
    //             throw new AuthorizationException('Cannot delete employee from another company.');
    //         }

    //         // Prevent self-deletion
    //         if ($employee->user_id === auth()->id()) {
    //             return $this->forbiddenResponse('You cannot delete your own account.');
    //         }

    //         $this->employeeCreationService->deleteEmployee($employee);

    //         return $this->successResponse(
    //             null,
    //             'Employee deleted successfully'
    //         );
    //     } catch (AuthorizationException $e) {
    //         Log::warning('Authorization failed for employee deletion', [
    //             'user_id' => auth()->id(),
    //             'user_role' => auth()->user()->getPrimaryRole(),
    //             'employee_id' => $employee->id,
    //             'error' => $e->getMessage()
    //         ]);

    //         return $this->forbiddenResponse($e->getMessage());
    //     } catch (\Exception $e) {
    //         Log::error('Failed to delete employee', [
    //             'error' => $e->getMessage(),
    //             'employee_id' => $employee->id,
    //             'user_id' => auth()->id()
    //         ]);

    //         return $this->errorResponse('Failed to delete employee: ' . $e->getMessage(), 500);
    //     }
    // }


    /**
 * Resend invitation email
 */
    // public function resendInvitation(Employee $employee): JsonResponse
    // {
    //     try {
    //         $user = auth()->user();

    //         Log::info('Resend invitation requested', [
    //             'user_id' => $user->id,
    //             'user_role' => $user->getPrimaryRole(),
    //             'employee_id' => $employee->id
    //         ]);

    //         // Check permission using Gate
    //         if (!Gate::allows('update', $employee)) {
    //             throw new AuthorizationException('You do not have permission to send invitations to this employee.');
    //         }

    //         // Ensure employee belongs to same company
    //         if ($employee->company_id !== $user->company_id) {
    //             return $this->forbiddenResponse('Cannot send invitation to employee from another company.');
    //         }

    //         $this->employeeCreationService->sendInvitationEmail($employee);

    //         return $this->successResponse(
    //             null,
    //             'Invitation email sent successfully'
    //         );
    //     } catch (AuthorizationException $e) {
    //         Log::warning('Authorization failed for resend invitation', [
    //             'user_id' => auth()->id(),
    //             'user_role' => auth()->user()->getPrimaryRole(),
    //             'employee_id' => $employee->id,
    //             'error' => $e->getMessage()
    //         ]);

    //         return $this->forbiddenResponse($e->getMessage());
    //     } catch (\Exception $e) {
    //         Log::error('Failed to resend invitation', [
    //             'error' => $e->getMessage(),
    //             'employee_id' => $employee->id
    //         ]);

    //         return $this->errorResponse('Failed to send invitation email.', 500);
    //     }
    // }


    // /**
    //  * Get direct reports
    //  */
    // public function directReports(Request $request): JsonResponse
    // {
    //     try {
    //         $user = auth()->user();

    //         if (!$user->employee) {
    //             return $this->forbiddenResponse('User does not have an employee record.');
    //         }

    //         $directReports = $user->employee->teamMembers()
    //             ->with(['user.roles', 'personalDetails', 'jobDetails'])
    //             ->paginate($request->get('per_page', 15));

    //         return $this->successResponse(
    //             EmployeeResource::collection($directReports),
    //             'Direct reports retrieved successfully'
    //         );
    //     } catch (\Exception $e) {
    //         Log::error('Failed to retrieve direct reports', [
    //             'error' => $e->getMessage(),
    //             'trace' => $e->getTraceAsString()
    //         ]);

    //         return $this->errorResponse('Failed to retrieve direct reports.', 500);
    //     }
    // }

}
