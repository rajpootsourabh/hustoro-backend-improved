<?php

namespace App\Services\Candidate;

use App\Models\Candidate;
use App\Models\Employee;
use App\Models\JobApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CandidateService
{
    /**
     * Create a new candidate
     */
    public function createCandidate(array $data, $companyId, $userId): array
    {
        DB::beginTransaction();

        try {
            // Check if candidate already exists with same email in this company
            $existingCandidate = Candidate::where('email', $data['email'])
                ->where('company_id', $companyId)
                ->first();

            if ($existingCandidate) {
                throw new \Exception('A candidate with this email already exists');
            }

            $candidate = Candidate::create([
                'company_id' => $companyId,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'current_designation' => $data['current_designation'] ?? null,
                'total_experience' => $data['total_experience'] ?? null,
                'current_ctc' => $data['current_ctc'] ?? null,
                'expected_ctc' => $data['expected_ctc'] ?? null,
                'notice_period' => $data['notice_period'] ?? null,
                'current_company' => $data['current_company'] ?? null,
                'country' => $data['country'] ?? null,
                'location' => $data['location'] ?? null,
                'education' => $data['education'] ?? null,
                'profile_pic' => $data['profile_pic'] ?? null,
                'resume' => $data['resume'] ?? null,
                'additional_info' => $data['additional_info'] ?? null,
                'social_profiles' => $data['social_profiles'] ?? null,
                'status' => 'new',
                'assigned_to' => $data['assigned_to'] ?? null,
                'created_by' => $userId,
                'updated_by' => $userId,
                'createdon' => now(),
                'modifiedon' => now(),
            ]);

            DB::commit();

            return [
                'success' => true,
                'candidate' => $candidate->load(['jobApplications']),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create candidate', [
                'company_id' => $companyId,
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);

            throw new \Exception('Failed to create candidate: ' . $e->getMessage());
        }
    }

    /**
     * Update a candidate
     */
    public function updateCandidate($candidateId, array $data, $companyId, $userId): array
    {
        DB::beginTransaction();

        try {
            $candidate = Candidate::where('company_id', $companyId)
                ->find($candidateId);

            if (!$candidate) {
                throw new \Exception('Candidate not found');
            }

            // If email is being changed, check for duplicates
            if (isset($data['email']) && $data['email'] !== $candidate->email) {
                $existingCandidate = Candidate::where('email', $data['email'])
                    ->where('company_id', $companyId)
                    ->where('id', '!=', $candidateId)
                    ->first();

                if ($existingCandidate) {
                    throw new \Exception('A candidate with this email already exists');
                }
            }

            $data['updated_by'] = $userId;
            $data['modifiedon'] = now();

            $candidate->update($data);

            DB::commit();

            return [
                'success' => true,
                'candidate' => $candidate->fresh()->load(['jobApplications']),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update candidate', [
                'candidate_id' => $candidateId,
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);

            throw new \Exception('Failed to update candidate: ' . $e->getMessage());
        }
    }

    /**
     * Assign candidate to an employee
     */
    public function assignCandidate($candidateId, $employeeId, array $data, $companyId, $userId): array
    {
        DB::beginTransaction();

        try {
            $candidate = Candidate::where('company_id', $companyId)
                ->find($candidateId);

            if (!$candidate) {
                throw new \Exception('Candidate not found');
            }

            // ✅ Employee exists & same company check
            $employee = Employee::where('company_id', $companyId)
                ->find($employeeId);

            if (!$employee) {
                throw new \Exception('Employee not found or does not belong to this company');
            }

            // Verify employee exists and belongs to same company
            $candidate->update([
                'assigned_to' => $employeeId,
                'updated_by' => $userId,
                'modifiedon' => now(),
            ]);

            // Add assignment notes if provided
            if (!empty($data['notes'])) {
                // You might want to log this assignment in a separate table
                Log::info('Candidate assignment notes', [
                    'candidate_id' => $candidateId,
                    'employee_id' => $employeeId,
                    'notes' => $data['notes'],
                    'assigned_by' => $userId
                ]);
            }

            DB::commit();

            return [
                'success' => true,
                'candidate' => $candidate->fresh()->load(['jobApplications']),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to assign candidate', [
                'candidate_id' => $candidateId,
                'employee_id' => $employeeId,
                'error' => $e->getMessage()
            ]);

            throw new \Exception('Failed to assign candidate: ' . $e->getMessage());
        }
    }

    /**
     * Get candidate statistics
     */
    public function getCandidateStats($companyId): array
    {
        try {
            $stats = Candidate::where('company_id', $companyId)
                ->select(
                    DB::raw('count(*) as total'),
                    DB::raw('count(case when status = "new" then 1 end) as new'),
                    DB::raw('count(case when status = "contacted" then 1 end) as contacted'),
                    DB::raw('count(case when status = "shortlisted" then 1 end) as shortlisted'),
                    DB::raw('count(case when status = "interview" then 1 end) as interview'),
                    DB::raw('count(case when status = "offer" then 1 end) as offer'),
                    DB::raw('count(case when status = "hired" then 1 end) as hired'),
                    DB::raw('count(case when status = "rejected" then 1 end) as rejected'),
                    DB::raw('count(case when status = "on_hold" then 1 end) as on_hold'),
                    DB::raw('count(case when assigned_to is not null then 1 end) as assigned'),
                    DB::raw('count(case when assigned_to is null then 1 end) as unassigned')
                )
                ->first();

            return [
                'total' => $stats->total ?? 0,
                'by_status' => [
                    'new' => $stats->new ?? 0,
                    'contacted' => $stats->contacted ?? 0,
                    'shortlisted' => $stats->shortlisted ?? 0,
                    'interview' => $stats->interview ?? 0,
                    'offer' => $stats->offer ?? 0,
                    'hired' => $stats->hired ?? 0,
                    'rejected' => $stats->rejected ?? 0,
                    'on_hold' => $stats->on_hold ?? 0,
                ],
                'assigned' => $stats->assigned ?? 0,
                'unassigned' => $stats->unassigned ?? 0,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get candidate statistics', [
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
}
