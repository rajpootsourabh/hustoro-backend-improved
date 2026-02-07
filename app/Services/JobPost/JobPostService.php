<?php

namespace App\Services\JobPost;

use App\Models\JobPost;
use App\Models\Company;
use App\Models\CompanyStage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class JobPostService
{
    /**
     * Create a new job post
     */
    public function createJobPost(array $data, $companyId, $userId): array
    {
        DB::beginTransaction();

        try {
            // Generate job code if not provided
            if (empty($data['job_code'])) {
                $data['job_code'] = $this->generateJobCode($companyId);
            }

            // Set default values
            $jobData = array_merge($data, [
                'company_id' => $companyId,
                'posted_by' => $userId,
                'status' => 'published',
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $job = JobPost::create($jobData);

            DB::commit();

            return [
                'success' => true,
                'job' => $job->load(['postedBy']),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create job post', [
                'company_id' => $companyId,
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);

            throw new \Exception('Failed to create job post: ' . $e->getMessage());
        }
    }

    /**
     * Update job post
     */
    public function updateJobPost($jobId, array $data, $companyId, $userId, bool $forceUpdate = false): array
    {
        DB::beginTransaction();

        try {
            $job = JobPost::where('company_id', $companyId)
                ->where('id', $jobId)
                ->first();

            if (!$job) {
                throw new \Exception('Job post not found');
            }

            // Prevent updating published jobs if not forced
            if ($job->status === 'published' && !$forceUpdate) {
                throw new \Exception('Cannot update a published job. Use force_update parameter if necessary.');
            }

            $job->update(array_merge($data, [
                'updated_by' => $userId,
            ]));

            DB::commit();

            return [
                'success' => true,
                'job' => $job->load(['postedBy']),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update job post', [
                'job_id' => $jobId,
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);

            throw new \Exception('Failed to update job post: ' . $e->getMessage());
        }
    }

    /**
     * Delete a job post
     */
    public function deleteJobPost($jobId, $companyId, $userId): array
    {
        DB::beginTransaction();

        try {
            $job = JobPost::where('company_id', $companyId)
                ->where('id', $jobId)
                ->first();

            if (!$job) {
                throw new \Exception('Job post not found');
            }

            // Check if job has active applications
            $applicationCount = $job->jobApplications()->count();
            if ($applicationCount > 0) {
                // Option 1: Soft delete and keep applications
                // Option 2: Return error message (current approach)
                return [
                    'success' => false,
                    'message' => "Cannot delete job post. It has {$applicationCount} active application(s). Archive it instead.",
                ];
            }

            // Check if job is published and has been active for less than 24 hours
            if ($job->status === 'published') {
                $publishedTime = $job->published_at ? now()->diffInHours($job->published_at) : 0;

                if ($publishedTime < 24) {
                    // Allow deletion of recently published jobs
                    $job->delete();

                    DB::commit();

                    return [
                        'success' => true,
                        'message' => 'Job post deleted successfully',
                        'deleted_at' => now()->toDateTimeString(),
                    ];
                } else {
                    // For published jobs older than 24 hours, suggest closing instead
                    return [
                        'success' => false,
                        'message' => 'Cannot delete published job post that has been active for more than 24 hours. Please close the job instead.',
                    ];
                }
            }

            // For draft, closed, or archived jobs - allow deletion
            $job->delete();

            DB::commit();

            return [
                'success' => true,
                'message' => 'Job post deleted successfully',
                'deleted_at' => now()->toDateTimeString(),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete job post in service', [
                'job_id' => $jobId,
                'company_id' => $companyId,
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Failed to delete job post: ' . $e->getMessage(),
            ];
        }
    }
    /**
     * Publish job post
     */
    public function publishJobPost($jobId, $companyId, $userId): array
    {
        DB::beginTransaction();

        try {
            $job = JobPost::where('company_id', $companyId)
                ->where('id', $jobId)
                ->first();

            if (!$job) {
                throw new \Exception('Job post not found');
            }

            if ($job->status === 'published') {
                throw new \Exception('Job post is already published');
            }

            if ($job->status === 'closed') {
                throw new \Exception('Cannot publish a closed job post');
            }

            $job->update([
                'status' => 'published',
                'published_at' => now(),
                'updated_by' => $userId,
            ]);

            DB::commit();

            return [
                'success' => true,
                'job' => $job->load(['postedBy']),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to publish job post', [
                'job_id' => $jobId,
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);

            throw new \Exception('Failed to publish job post: ' . $e->getMessage());
        }
    }

    /**
     * Duplicate job post
     */
    public function duplicateJobPost($jobId, $companyId, $userId): array
    {
        DB::beginTransaction();

        try {
            $originalJob = JobPost::where('company_id', $companyId)
                ->find($jobId);

            if (!$originalJob) {
                throw new \Exception('Job post not found');
            }

            // Create a copy of the job post
            $newJob = $originalJob->replicate();
            $newJob->job_code = $this->generateJobCode($companyId);
            $newJob->status = 'draft';
            $newJob->published_at = null;
            $newJob->created_by = $userId;
            $newJob->updated_by = $userId;
            $newJob->save();

            DB::commit();

            return [
                'success' => true,
                'job' => $newJob->load(['postedBy']),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to duplicate job post', [
                'job_id' => $jobId,
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);

            throw new \Exception('Failed to duplicate job post: ' . $e->getMessage());
        }
    }

    /**
     * Search job posts
     */
    public function searchJobPosts(array $criteria, $companyId)
    {
        try {
            $query = JobPost::where('company_id', $companyId)
                ->where(function ($q) use ($criteria) {
                    $searchQuery = $criteria['query'];
                    $q->where('job_title', 'like', "%{$searchQuery}%")
                        ->orWhere('job_code', 'like', "%{$searchQuery}%")
                        ->orWhere('description', 'like', "%{$searchQuery}%")
                        ->orWhere('keywords', 'like', "%{$searchQuery}%")
                        ->orWhere('department', 'like', "%{$searchQuery}%");
                });

            // Apply filters
            if (!empty($criteria['location'])) {
                $query->where('job_location', 'like', "%{$criteria['location']}%");
            }

            if (!empty($criteria['type'])) {
                $query->where('job_workplace', $criteria['type']);
            }

            if (!empty($criteria['department'])) {
                $query->where('department', $criteria['department']);
            }

            if (!empty($criteria['status'])) {
                $query->where('status', $criteria['status']);
            } elseif (empty($criteria['include_closed'])) {
                $query->where('status', '!=', 'closed');
            }

            $perPage = $criteria['per_page'] ?? 10;

            return $query->paginate($perPage);
        } catch (\Exception $e) {
            Log::error('Failed to search job posts', [
                'company_id' => $companyId,
                'criteria' => $criteria,
                'error' => $e->getMessage()
            ]);

            throw new \Exception('Failed to search job posts: ' . $e->getMessage());
        }
    }

    /**
     * Get job post statistics
     */
    public function getJobPostStats($companyId): array
    {
        try {
            return [
                'status_counts' => JobPost::where('company_id', $companyId)
                    ->select('status', DB::raw('count(*) as count'))
                    ->groupBy('status')
                    ->pluck('count', 'status')
                    ->toArray(),
                'department_counts' => JobPost::where('company_id', $companyId)
                    ->whereNotNull('department')
                    ->select('department', DB::raw('count(*) as count'))
                    ->groupBy('department')
                    ->pluck('count', 'department')
                    ->toArray(),
                'employment_type_counts' => JobPost::where('company_id', $companyId)
                    ->whereNotNull('employment_type')
                    ->select('employment_type', DB::raw('count(*) as count'))
                    ->groupBy('employment_type')
                    ->pluck('count', 'employment_type')
                    ->toArray(),
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get job post statistics', [
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);

            return [
                'status_counts' => [],
                'department_counts' => [],
                'employment_type_counts' => [],
            ];
        }
    }

    /**
     * Get jobs with application statistics for dashboard
     */
    public function getJobsWithStats(int $companyId): array
    {
        try {
            // Get active hiring stages
            $stages = CompanyStage::where('company_id', $companyId)
                ->where('is_active', true)
                ->orderBy('stage_order', 'asc')
                ->get(['id', 'name', 'stage_order']);


            // Get jobs with application counts
            $jobs = DB::table('job_posts as jp')
                ->select([
                    'jp.id',
                    'jp.job_title',
                    'jp.job_code',
                    'jp.job_location',
                    'jp.job_workplace',
                    'jp.department',
                    'jp.status',
                    'jp.createdon',
                    DB::raw('COUNT(ja.id) as total_candidates')
                ])
                ->leftJoin('job_applications as ja', function ($join) {
                    $join->on('jp.id', '=', 'ja.job_post_id')
                        ->where('ja.status', '=', 'active');
                })
                ->where('jp.company_id', $companyId)
                ->groupBy(
                    'jp.id',
                    'jp.job_title',
                    'jp.job_code',
                    'jp.job_location',
                    'jp.job_workplace',
                    'jp.department',
                    'jp.status',
                    'jp.createdon'
                )
                ->orderBy('jp.createdon', 'desc')
                ->get();

            // Early return if no jobs
            if ($jobs->isEmpty()) {
                return [
                    'data' => [],
                    'total_jobs' => 0,
                    'total_applications' => 0,
                ];
            }

            // Get stage-wise counts for all jobs
            $stageCounts = DB::table('job_applications as ja')
                ->select([
                    'ja.job_post_id',
                    'ja.current_stage_id',
                    'cs.name as stage_name',
                    DB::raw('COUNT(*) as count')
                ])
                ->join('company_stages as cs', 'ja.current_stage_id', '=', 'cs.id')
                ->where('ja.status', 'active')
                ->whereIn('ja.job_post_id', $jobs->pluck('id'))
                ->groupBy('ja.job_post_id', 'ja.current_stage_id', 'cs.name')
                ->get()
                ->groupBy('job_post_id');

            // Format the response
            $jobsWithStats = $jobs->map(function ($job) use ($stages, $stageCounts) {
                $stats = [
                    'job_id' => $job->id,
                    'resource_count' => $job->total_candidates,
                ];

                // Add stage counts
                $jobStageCounts = $stageCounts->get($job->id, collect());

                foreach ($stages as $stage) {
                    $stageKey = strtolower(str_replace(' ', '_', $stage->name));
                    $stageCount = $jobStageCounts->firstWhere('current_stage_id', $stage->id);
                    $stats[$stageKey] = $stageCount ? $stageCount->count : 0;
                }

                // Calculate active candidates
                $activeCandidates = 0;
                if ($stages->count() > 0) {
                    $activeStages = $stages->slice(0, -1);
                    foreach ($activeStages as $stage) {
                        $stageKey = strtolower(str_replace(' ', '_', $stage->name));
                        $activeCandidates += $stats[$stageKey] ?? 0;
                    }
                } else {
                    $activeCandidates = $job->total_candidates;
                }

                $stats['active_candidates'] = $activeCandidates;

                return [
                    'job' => [
                        'id' => $job->id,
                        'job_title' => $job->job_title,
                        'job_code' => $job->job_code,
                        'job_location' => $job->job_location,
                        'job_workplace' => $job->job_workplace,
                        'department' => $job->department,
                        'status' => $job->status,
                        'createdon' => $job->createdon,
                    ],
                    'stats' => $stats
                ];
            });

            return [
                'data' => $jobsWithStats,
                'total_jobs' => $jobs->count(),
                'total_applications' => $jobs->sum('total_candidates'),
            ];
        } catch (\Exception $e) {
            throw new \Exception('Failed to retrieve jobs with statistics: ' . $e->getMessage());
        }
    }

    /**
     * Generate unique job code
     */
    private function generateJobCode($companyId): string
    {
        $prefix = 'JOB';
        $company = Company::find($companyId);
        $companyCode = $company ? strtoupper(substr(str_replace(' ', '', $company->name), 0, 3)) : 'COM';
        $year = date('Y');

        $latestJob = JobPost::where('company_id', $companyId)
            ->where('job_code', 'like', "{$prefix}-{$companyCode}-{$year}-%")
            ->orderBy('job_code', 'desc')
            ->first();

        if ($latestJob) {
            $lastNumber = (int) substr($latestJob->job_code, -4);
            $nextNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $nextNumber = '0001';
        }

        return "{$prefix}-{$companyCode}-{$year}-{$nextNumber}";
    }
}
