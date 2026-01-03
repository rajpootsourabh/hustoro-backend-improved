<?php

namespace App\Services\JobPost;

use App\Models\JobPost;
use App\Models\JobApplication;
use App\Models\Candidate;
use App\Models\CompanyStage;
use App\Models\ApplicationStageHistory;
use App\Notifications\NewJobApplicationNotification;
use App\Services\User\UserAccountService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class JobApplicationService
{

    public function __construct(
        private UserAccountService $userAccountService,
    ) {}

    /**
     * Apply for a job
     */
    public function applyForJob(array $data, $userId, $jobId): array
    {
        DB::beginTransaction();

        try {
            $job = JobPost::find($jobId);
            if (!$job) {
                throw new \Exception('Job post not found');
            }

            // Validate application constraints
            $this->validateJobApplication($data['email'], $job);

            // Check if candidate already exists or create new one
            $candidate = $this->findOrCreateCandidate($data, $job->company_id, $userId);

            // Get the first hiring stage
            $firstStage = CompanyStage::where('company_id', $job->company_id)
                ->where('type', 'hiring')
                ->orderBy('stage_order')
                ->first();

            // Create job application
            $application = JobApplication::create([
                'candidate_id' => $candidate->id,
                'job_post_id' => $jobId,
                'current_stage_id' => $firstStage?->id,
                'current_stage_name' => $firstStage?->name ?? 'Applied',
                'status' => 'active',
                'source' => $data['source'] ?? 'career_site',
                'applied_at' => now(),
                'created_by' => $userId,
                'updated_by' => $userId,
                'createdon' => now(),
                'modifiedon' => now(),
            ]);

            // Update candidate status if it's 'new'
            if ($candidate->status === 'new') {
                $candidate->update([
                    'status' => 'contacted',
                    'updated_by' => $userId,
                ]);
            }

            DB::commit();

            // Send notifications
            // $this->sendApplicationNotification($application, $job);

            return [
                'success' => true,
                'application' => $application->load(['candidate', 'jobPost', 'currentStage']),
                'candidate' => $candidate,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to apply for job', [
                'user_id' => $userId,
                'job_id' => $jobId,
                'error' => $e->getMessage(),
                'data' => $data
            ]);

            throw new \Exception('Failed to submit application: ' . $e->getMessage());
        }
    }

    /**
     * Find or create candidate
     */
    private function findOrCreateCandidate(array $data, $companyId, $userId): Candidate
    {
        // Try to find existing candidate by email
        $candidate = Candidate::where('email', $data['email'])
            ->where('company_id', $companyId)
            ->first();

        if ($candidate) {
            // Update candidate information if provided
            $updateData = [];
            $candidateFields = [
                'first_name',
                'last_name',
                'phone',
                'current_designation',
                'total_experience',
                'current_ctc',
                'expected_ctc',
                'notice_period',
                'current_company',
                'country',
                'location',
                'education',
                'resume',
                'profile_pic'
            ];

            foreach ($candidateFields as $field) {
                if (isset($data[$field]) && $data[$field] !== null) {
                    $updateData[$field] = $data[$field];
                }
            }

            if (!empty($updateData)) {
                $updateData['updated_by'] = $userId;
                $candidate->update($updateData);
            }

            return $candidate;
        }

        // Create new candidate
        return Candidate::create([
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
            'status' => 'new', //will be decided later
            'created_by' => $userId,
            'updated_by' => $userId,
            'createdon' => now(),
            'modifiedon' => now(),
        ]);
    }

    /**
     * Validate job application constraints
     */
    private function validateJobApplication($email, JobPost $job): void
    {
        // Check if job is published
        if ($job->status !== 'published') {
            throw new \Exception('This job is not currently accepting applications');
        }

        // Check if candidate already applied for this specific job
        $existingApplication = JobApplication::whereHas('candidate', function ($q) use ($email, $job) {
            $q->where('email', $email)
                ->where('company_id', $job->company_id);
        })
            ->where('status', '<>', 'rejected') // only consider active applications as duplicate
            ->first();

        if ($existingApplication) {
            throw new \Exception('You already have an active application in this company');
        }

        // Check if job is closed or archived
        if (in_array($job->status, ['closed', 'archived'])) {
            throw new \Exception('This job is no longer accepting applications');
        }
    }

    /**
     * Update application stage
     */
    public function moveApplicationStage($applicationId, array $data, $userId): array
    {
        DB::beginTransaction();

        try {
            $application = JobApplication::find($applicationId);
            if (!$application) {
                throw new \Exception('Application not found');
            }

            $toStage = CompanyStage::find($data['stage_id']);
            if (!$toStage) {
                throw new \Exception('Target stage not found');
            }

            // Record current stage before update
            $fromStageId = $application->current_stage_id;
            $fromStageName = $application->current_stage_name;

            // Update application stage
            $application->update([
                'current_stage_id' => $toStage->id,
                'current_stage_name' => $toStage->name,
                'updated_by' => $userId,
                'modifiedon' => now(),
            ]);

            // Create stage history record
            ApplicationStageHistory::create([
                'job_application_id' => $application->id,
                'from_stage_id' => $fromStageId,
                'to_stage_id' => $toStage->id,
                'from_stage_name' => $fromStageName,
                'to_stage_name' => $toStage->name,
                'changed_by' => $userId,
                'notes' => $data['notes'] ?? null,
                'changed_at' => now(),
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            // Update candidate status if moving to specific stages
            $candidate = $application->candidate;
            $stageName = strtolower($toStage->name);

            if (in_array($stageName, ['shortlisted', 'interview', 'offer', 'hired', 'rejected'])) {
                $candidate->update([
                    'status' => $stageName,
                    'updated_by' => $userId,
                ]);
            }

            // Check if this is the last stage in the company's pipeline
            $this->checkAndHandleLastStage($toStage, $candidate, $application, $userId);

            DB::commit();

            return [
                'success' => true,
                'application' => $application->load(['candidate', 'jobPost', 'currentStage']),
                'from_stage' => $fromStageName,
                'to_stage' => $toStage->name,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to move application stage', [
                'application_id' => $applicationId,
                'error' => $e->getMessage()
            ]);

            throw new \Exception('Failed to move application stage: ' . $e->getMessage());
        }
    }

    /**
     * Check if the stage is the last stage and create user if needed
     */
    private function checkAndHandleLastStage(CompanyStage $stage, Candidate $candidate, JobApplication $application, $userId): void
    {
        try {
            // Get all stages for the company
            $companyStages = CompanyStage::where('company_id', $stage->company_id)
                ->orderBy('stage_order', 'asc')
                ->get();

            $lastStage = $companyStages->last();
            $isLastStage = $lastStage && $lastStage->id === $stage->id;

            if ($isLastStage && !$candidate->user_id) {
                // This is the last stage and candidate doesn't have user yet
                // Create user account
                $this->userAccountService->createUserForExistingCandidate(
                    $candidate,
                    [],
                    $userId
                );

                Log::info('User account created for candidate reaching last stage', [
                    'candidate_id' => $candidate->id,
                    'stage_id' => $stage->id,
                    'application_id' => $application->id,
                ]);
            } elseif (!$isLastStage && $candidate->user_id) {
                // Moving back from last stage - update user status but don't delete
                $user = $candidate->user;
                Log::info('User account deactivated as candidate moved back from last stage', [
                        'user_id' => $user->id,
                        'stage_id' => $stage->id,
                        'application_id' => $application->id,
                    ]);

                if ($user) {
                    // Option 1: Deactivate user account (recommended)
                    $user->update([
                        'is_active' => false,
                        'status' => 'inactive',
                        'deactivated_at' => now(),
                        'updated_by' => $userId,
                    ]);

                    // Option 2: Keep account active but update role or permissions
                    // $this->userAccountService->updateUserRole($user->id, 'candidate_on_hold');

                    Log::info('User account deactivated as candidate moved back from last stage', [
                        'candidate_id' => $candidate->id,
                        'user_id' => $user->id,
                        'stage_id' => $stage->id,
                        'application_id' => $application->id,
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to handle user account status', [
                'candidate_id' => $candidate->id,
                'stage_id' => $stage->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get application statistics
     */
    public function getStatistics($companyId, array $filters = []): array
    {
        try {
            $query = JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            });

            if (!empty($filters['job_id'])) {
                $query->where('job_post_id', $filters['job_id']);
            }

            // Apply time frame filter
            if (!empty($filters['time_frame'])) {
                $query = $this->applyTimeFrameFilter($query, $filters['time_frame']);
            }

            // Total counts
            $totalApplications = $query->count();
            $activeApplications = $query->clone()->where('status', 'active')->count();
            $hiredApplications = $query->clone()->where('current_stage_name', 'Hired')->count();
            $rejectedApplications = $query->clone()->where('status', 'rejected')->count();
            $withdrawnApplications = $query->clone()->where('status', 'withdrawn')->count();

            // Stage-wise counts
            $stageCounts = JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
                ->where('status', 'active')
                ->select('current_stage_name', DB::raw('count(*) as count'))
                ->groupBy('current_stage_name')
                ->pluck('count', 'current_stage_name')
                ->toArray();

            // Applications over time
            $applicationsOverTime = $this->getApplicationsOverTime($companyId, $filters['time_frame'] ?? 'month', $filters['job_id'] ?? null);

            // Source analysis
            $sourceAnalysis = JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
                ->whereNotNull('source')
                ->select('source', DB::raw('count(*) as count'))
                ->groupBy('source')
                ->orderBy('count', 'desc')
                ->limit(10)
                ->pluck('count', 'source')
                ->toArray();

            return [
                'overall' => [
                    'total' => $totalApplications,
                    'active' => $activeApplications,
                    'hired' => $hiredApplications,
                    'rejected' => $rejectedApplications,
                    'withdrawn' => $withdrawnApplications,
                    'conversion_rate' => $totalApplications > 0 ?
                        round(($hiredApplications / $totalApplications) * 100, 2) : 0,
                ],
                'stages' => $stageCounts,
                'time_analysis' => [
                    'applications_over_time' => $applicationsOverTime,
                    'time_frame' => $filters['time_frame'] ?? 'month',
                ],
                'sources' => $sourceAnalysis,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get application statistics', [
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);

            throw new \Exception('Failed to retrieve application statistics');
        }
    }

    /**
     * Reject application
     */
    public function rejectApplication(JobApplication $application, array $data, $userId): array
    {
        DB::beginTransaction();

        try {
            // No need to find the application again - it's already passed as an instance

            $application->update([
                'status' => 'rejected',
                'rejection_reason' => $data['rejection_reason'],
                'rejected_at' => now(),
                'updated_by' => $userId,
                'modifiedon' => now(),
            ]);

            // Update candidate status
            $candidate = $application->candidate;
            $candidate->update([
                'status' => 'rejected',
                'updated_by' => $userId,
            ]);

            DB::commit();

            // Notify candidate if requested
            if (!empty($data['notify_candidate'])) {
                $this->notifyCandidateRejection($application, $data['rejection_reason']);
            }

            return [
                'success' => true,
                'application' => $application->load(['candidate', 'jobPost']),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to reject application in service', [
                'application_id' => $application->id,
                'error' => $e->getMessage()
            ]);

            throw new \Exception('Failed to reject application: ' . $e->getMessage());
        }
    }

    /**
     * Send notification for new application
     */
    // private function sendApplicationNotification(JobApplication $application, JobPost $job): void
    // {
    //     try {
    //         $recipients = collect();

    //         // Add job poster
    //         if ($job->posted_by) {
    //             $recipients->push(\App\Models\User::find($job->posted_by));
    //         }

    //         // Remove null values
    //         $recipients = $recipients->filter();

    //         // if ($recipients->isNotEmpty()) {
    //         //     Notification::send($recipients, new NewJobApplicationNotification($application, $job));
    //         // }
    //     } catch (\Exception $e) {
    //         Log::error('Failed to send application notification', [
    //             'application_id' => $application->id,
    //             'error' => $e->getMessage()
    //         ]);
    //     }
    // }

    /**
     * Apply time frame filter to query
     */
    private function applyTimeFrameFilter($query, $timeFrame)
    {
        $startDate = match ($timeFrame) {
            'week' => now()->subWeek(),
            'month' => now()->subMonth(),
            'quarter' => now()->subQuarter(),
            'year' => now()->subYear(),
            default => now()->subMonth(),
        };

        return $query->where('applied_at', '>=', $startDate);
    }

    /**
     * Get applications over time data
     */
    private function getApplicationsOverTime($companyId, $timeFrame, $jobId = null): array
    {
        $query = JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        });

        if ($jobId) {
            $query->where('job_post_id', $jobId);
        }

        // Apply time frame
        $query = $this->applyTimeFrameFilter($query, $timeFrame);

        // Group by date
        return $query->select(
            DB::raw('DATE(applied_at) as date'),
            DB::raw('count(*) as count')
        )
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date')
            ->toArray();
    }

    /**
     * Notify candidate about rejection
     */
    private function notifyCandidateRejection(JobApplication $application, $reason): void
    {
        // Implement notification logic here
        // This would typically send an email to the candidate
        Log::info('Candidate rejection notification would be sent', [
            'candidate_email' => $application->candidate->email,
            'application_id' => $application->id,
            'reason' => $reason
        ]);
    }
}
