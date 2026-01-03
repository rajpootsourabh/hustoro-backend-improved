<?php

namespace App\Http\Resources\Api\V1\Employee;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_code' => $this->employee_code,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'middle_name' => $this->middle_name,
            'preferred_name' => $this->preferred_name,
            'full_name' => $this->full_name,
            'personal_email' => $this->personal_email,
            'phone' => $this->phone,
            'profile_image' => $this->profile_image,
            'status' => $this->status,
            'created_on' => $this->createdon?->toIso8601String(),
            'modified_on' => $this->modifiedon?->toIso8601String(),

            // User account info
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'email' => $this->user->email,
                    'is_active' => (bool) $this->user->is_active,
                    'roles' => $this->user->roles->map(function ($role) {
                        return [
                            'name' => $role->name,
                            'slug' => $role->slug,
                        ];
                    })
                ];
            }),

            // Personal details
            'personal_details' => $this->whenLoaded('personalDetails', function () {
                return $this->personalDetails ? [
                    'gender' => $this->personalDetails->gender,
                    'birthdate' => $this->personalDetails->birthdate?->toIso8601String(),
                    'marital_status' => $this->personalDetails->marital_status,
                    'nationality' => $this->personalDetails->nationality,
                    'country' => $this->personalDetails->country,
                    'address' => $this->personalDetails->address,
                    'social_media' => $this->personalDetails->social_media ?? [],
                ] : null;
            }),

            // Job details
            'job_details' => $this->whenLoaded('jobDetails', function () {
                return $this->jobDetails ? [
                    'job_title' => $this->jobDetails->job_title,
                    'department' => $this->jobDetails->department,
                    'division' => $this->jobDetails->division,
                    'employment_type' => $this->jobDetails->employment_type,
                    'workplace' => $this->jobDetails->workplace,
                    'work_location' => $this->jobDetails->work_location,
                    'manager_id' => $this->jobDetails->manager_id,
                    'start_date' => $this->jobDetails->start_date?->toIso8601String(),
                    'effective_date' => $this->jobDetails->effective_date?->toIso8601String(),
                    'hire_date' => $this->jobDetails->hire_date?->toIso8601String(),
                    'work_schedule' => $this->jobDetails->work_schedule,
                ] : null;
            }),

            // Compensation details
            'compensation_details' => $this->whenLoaded('compensationDetails', function () {
                return $this->compensationDetails ? [
                    'salary' => (float) $this->compensationDetails->salary,
                    'currency' => $this->compensationDetails->currency,
                    'pay_frequency' => $this->compensationDetails->pay_frequency,
                    'bank_name' => $this->compensationDetails->bank_name,
                    'account_number' => $this->compensationDetails->account_number,
                    'iban' => $this->compensationDetails->iban,
                    'tax_id' => $this->compensationDetails->tax_id,
                ] : null;
            }),

            // Experience details
            'experience_details' => $this->whenLoaded('experienceDetails', function () {
                return $this->experienceDetails ? [
                    'education' => $this->experienceDetails->education ?? [],
                    'work_experience' => $this->experienceDetails->work_experience ?? [],
                    'skills' => $this->experienceDetails->skills ?? [],
                    'languages' => $this->experienceDetails->languages ?? [],
                    'certifications' => $this->experienceDetails->certifications ?? [],
                    'resume' => $this->experienceDetails->resume,
                ] : null;
            }),

            // Emergency contacts
            'emergency_contacts' => $this->whenLoaded('emergencyContacts', function () {
                return $this->emergencyContacts->map(function ($contact) {
                    return [
                        'id' => $contact->id,
                        'contact_name' => $contact->contact_name,
                        'contact_phone' => $contact->contact_phone,
                        'relationship' => $contact->relationship,
                        'address' => $contact->address,
                        'is_primary' => (bool) $contact->is_primary,
                    ];
                });
            }),

            // Legal documents
            'legal_documents' => $this->whenLoaded('legalDocuments', function () {
                return $this->legalDocuments->map(function ($document) {
                    return [
                        'id' => $document->id,
                        'document_type' => $document->document_type,
                        'document_name' => $document->document_name,
                        'document_path' => $document->document_path,
                        'issue_date' => $document->issue_date?->toIso8601String(),
                        'expiry_date' => $document->expiry_date?->toIso8601String(),
                        'notes' => $document->notes,
                        'is_verified' => (bool) $document->is_verified,
                        'verified_by' => $document->verified_by,
                        'verified_at' => $document->verified_at?->toIso8601String(),
                    ];
                });
            }),

            // Leave balances
            'leave_balances' => $this->whenLoaded('leaveBalances', function () {
                return $this->leaveBalances->map(function ($balance) {
                    return [
                        'id' => $balance->id,
                        'time_off_type' => $balance->timeOffType->name,
                        'year' => $balance->year,
                        'allocated_days' => (float) $balance->allocated_days,
                        'used_days' => (float) $balance->used_days,
                        'remaining_days' => (float) ($balance->allocated_days - $balance->used_days),
                    ];
                });
            }),
        ];
    }
}