<?php

namespace App\Policies;

use App\Helpers\RoleCapabilities;
use App\Models\Candidate;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CandidatePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any candidates.
     */
    public function viewAny(User $user): bool
    {
        // Platform admin can view all candidates
        if ($user->isPlatformSuperAdmin()) {
            return RoleCapabilities::can('full_crud_candidates', $user->getPrimaryRole(), $user);
        }

        // Company owner has read-only access to all candidates
        if ($user->isCompanyOwner()) {
            return RoleCapabilities::can('read_all_candidates', $user->getPrimaryRole(), $user);
        }

        // Employees and managers can view assigned candidates
        return RoleCapabilities::can('view_assigned_candidates', $user->getPrimaryRole(), $user);
    }

    /**
     * Determine whether the user can view the candidate.
     */
    public function view(User $user, Candidate $candidate): bool
    {
        // Platform admin can view any candidate
        if ($user->isPlatformSuperAdmin()) {
            return RoleCapabilities::can('full_crud_candidates', $user->getPrimaryRole(), $user);
        }

        // Check if user belongs to same company
        if ($candidate->company_id !== $user->company_id) {
            return false;
        }

        // Candidate can view their own profile
        if ($user->isCandidate() && $user->candidate && $user->candidate->id === $candidate->id) {
            return RoleCapabilities::can('view_own_profile', $user->getPrimaryRole(), $user);
        }

        // Company owner has read-only access
        if ($user->isCompanyOwner()) {
            return RoleCapabilities::can('read_all_candidates', $user->getPrimaryRole(), $user);
        }

        // Check if employee is assigned to this candidate
        if ($user->employee && $user->employee->assignedCandidates()->where('candidate_id', $candidate->id)->exists()) {
            return RoleCapabilities::can('view_assigned_candidates', $user->getPrimaryRole(), $user);
        }

        return false;
    }

    /**
     * Determine whether the user can create candidates.
     */
    public function create(User $user): bool
    {
        // Platform admin can create candidates
        if ($user->isPlatformSuperAdmin()) {
            return RoleCapabilities::can('full_crud_candidates', $user->getPrimaryRole(), $user);
        }

        // Company owner, employees, and managers can add candidates
        return RoleCapabilities::can('add_candidates', $user->getPrimaryRole(), $user);
    }

    /**
     * Determine whether the user can update the candidate.
     */
    public function update(User $user, Candidate $candidate): bool
    {
        // Platform admin can update any candidate
        if ($user->isPlatformSuperAdmin()) {
            return RoleCapabilities::can('full_crud_candidates', $user->getPrimaryRole(), $user);
        }

        // Check if user belongs to same company
        if ($candidate->company_id !== $user->company_id) {
            return false;
        }

        // Candidate can update their own profile
        if ($user->isCandidate() && $user->candidate && $user->candidate->id === $candidate->id) {
            return RoleCapabilities::can('update_own_profile', $user->getPrimaryRole(), $user);
        }

        // Company owner has read-only access (cannot update)
        if ($user->isCompanyOwner()) {
            return false;
        }

        // Check if employee is assigned to this candidate
        if ($user->employee && $user->employee->assignedCandidates()->where('candidate_id', $candidate->id)->exists()) {
            return true; // Assigned employees can update
        }

        return false;
    }

    /**
     * Determine whether the user can delete the candidate.
     */
    public function delete(User $user, Candidate $candidate): bool
    {
        // Only platform admin can delete candidates
        if ($user->isPlatformSuperAdmin()) {
            return RoleCapabilities::can('delete_candidates', $user->getPrimaryRole(), $user);
        }

        return false;
    }

    /**
     * Determine whether the user can move candidates.
     */
    public function moveCandidate(User $user, Candidate $candidate): bool
    {
        // Platform admin cannot move candidates
        if ($user->isPlatformSuperAdmin()) {
            return false;
        }

        // Check if user belongs to same company
        if ($candidate->company_id !== $user->company_id) {
            return false;
        }

        // Company owner can move candidates
        if ($user->isCompanyOwner()) {
            return RoleCapabilities::can('move_candidates', $user->getPrimaryRole(), $user);
        }

        // Check if employee is assigned to this candidate
        if ($user->employee && $user->employee->assignedCandidates()->where('candidate_id', $candidate->id)->exists()) {
            return RoleCapabilities::can('move_assigned_candidates', $user->getPrimaryRole(), $user);
        }

        return false;
    }

    /**
     * Determine whether the user can reject candidates.
     */
    public function rejectCandidate(User $user, Candidate $candidate): bool
    {
        // Platform admin cannot reject candidates
        if ($user->isPlatformSuperAdmin()) {
            return false;
        }

        // Company owner cannot reject candidates
        if ($user->isCompanyOwner()) {
            return false;
        }

        // Check if user belongs to same company
        if ($candidate->company_id !== $user->company_id) {
            return false;
        }

        // Check if employee is assigned to this candidate
        if ($user->employee && $user->employee->assignedCandidates()->where('candidate_id', $candidate->id)->exists()) {
            return RoleCapabilities::can('reject_assigned_candidates', $user->getPrimaryRole(), $user);
        }

        return false;
    }

    /**
     * Determine whether the user can comment on candidates.
     */
    public function comment(User $user, Candidate $candidate): bool
    {
        // Platform admin cannot comment (unless they have employee role)
        if ($user->isPlatformSuperAdmin() && !$user->employee) {
            return false;
        }

        // Check if user belongs to same company
        if ($candidate->company_id !== $user->company_id) {
            return false;
        }

        // Company owner, employees, and managers can comment
        return RoleCapabilities::can('comment_on_candidates', $user->getPrimaryRole(), $user);
    }

    /**
     * Determine whether the user can schedule interviews.
     */
    public function scheduleInterview(User $user, Candidate $candidate): bool
    {
        // Platform admin cannot schedule interviews (unless they have employee role)
        if ($user->isPlatformSuperAdmin() && !$user->employee) {
            return false;
        }

        // Check if user belongs to same company
        if ($candidate->company_id !== $user->company_id) {
            return false;
        }

        // Company owner, employees, and managers can schedule interviews
        return RoleCapabilities::can('schedule_interviews', $user->getPrimaryRole(), $user);
    }
}