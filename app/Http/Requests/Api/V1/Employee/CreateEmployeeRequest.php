<?php

namespace App\Http\Requests\Api\V1\Employee;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Carbon;

class CreateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // ========== BASIC EMPLOYEE INFO ==========
            'first_name' => 'required|string|max:191',
            'last_name' => 'required|string|max:191',
            'email' => 'required|email|max:191|unique:users,email',
            'personal_email' => 'required|email|max:191|unique:employees,personal_email',
            'phone' => 'nullable|string|max:20',
            'employee_code' => 'nullable|string|max:191|unique:employees,employee_code',
            'profile_image' => 'nullable|string|max:191',
            'middle_name' => 'nullable|string|max:191',
            'preferred_name' => 'nullable|string|max:191',
            'status' => 'nullable|in:active,inactive',
            'manager_id' => 'nullable|exists:employees,id',

            // ========== PERSONAL DETAILS (OPTIONAL FOR CREATE) ==========
            'personal_details' => 'nullable|array',
            'personal_details.gender' => 'nullable|in:male,female,other',
            'personal_details.birthdate' => 'nullable|date',
            'personal_details.marital_status' => 'nullable|in:single,married,divorced,widowed',
            'personal_details.nationality' => 'nullable|string|max:191',
            'personal_details.country' => 'nullable|string|max:191',
            'personal_details.address' => 'nullable|string',
            'personal_details.social_media' => 'nullable|array',

            // ========== JOB DETAILS (REQUIRED FOR CREATE) ==========
            'job_details' => 'required|array',
            'job_details.job_title' => 'required|string|max:191',
            'job_details.department' => 'required|string|max:191',
            'job_details.division' => 'nullable|string|max:191',
            'job_details.employment_type' => 'required|in:full_time,part_time,contract,intern',
            'job_details.workplace' => 'required|in:onsite,hybrid,remote',
            'job_details.work_location' => 'required|string|max:191',
            'job_details.start_date' => 'required|date',
            'job_details.hire_date' => 'nullable|date', // NEW: Added hire_date
            'job_details.effective_date' => 'nullable|date',
            'job_details.work_schedule' => 'nullable|string|max:191',

            // ========== COMPENSATION DETAILS (OPTIONAL) ==========
            'compensation_details' => 'nullable|array',
            'compensation_details.salary' => 'nullable|numeric|min:0',
            'compensation_details.currency' => 'nullable|string|max:10',
            'compensation_details.pay_frequency' => 'nullable|in:monthly,biweekly,weekly,annual',
            'compensation_details.bank_name' => 'nullable|string|max:191',
            'compensation_details.account_number' => 'nullable|string|max:191',
            'compensation_details.iban' => 'nullable|string|max:191',
            'compensation_details.tax_id' => 'nullable|string|max:191',

            // ========== EXPERIENCE DETAILS (OPTIONAL) ==========
            'experience_details' => 'nullable|array',
            'experience_details.education' => 'nullable|array',
            'experience_details.work_experience' => 'nullable|array',
            'experience_details.skills' => 'nullable|array',
            'experience_details.languages' => 'nullable|array',
            'experience_details.certifications' => 'nullable|array',
            'experience_details.resume' => 'nullable|string|max:191',

            // ========== EMERGENCY CONTACTS (OPTIONAL) ==========
            'emergency_contacts' => 'nullable|array',
            'emergency_contacts.*.contact_name' => 'nullable|string|max:191',
            'emergency_contacts.*.contact_phone' => 'nullable|string|max:191',
            'emergency_contacts.*.relationship' => 'nullable|string|max:191',
            'emergency_contacts.*.address' => 'nullable|string|max:191',
            'emergency_contacts.*.is_primary' => 'nullable|boolean',

            // ========== LEGAL DOCUMENTS (OPTIONAL) ==========
            'legal_documents' => 'nullable|array',
            'legal_documents.*.document_type' => 'nullable|string|max:191',
            'legal_documents.*.document_name' => 'nullable|string|max:191',
            'legal_documents.*.document_path' => 'nullable|string|max:191',
            'legal_documents.*.issue_date' => 'nullable|date',
            'legal_documents.*.expiry_date' => 'nullable|date',
            'legal_documents.*.notes' => 'nullable|string',
            'legal_documents.*.is_verified' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'This email is already registered in the system.',
            'personal_email.unique' => 'This personal email is already used by another employee.',
            'employee_code.unique' => 'This employee code is already assigned to another employee.',
            'manager_id.exists' => 'The selected manager does not exist.',
            'role.in' => 'Invalid role selected.',
        ];
    }

    /**
     * Custom validation after rules
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $data = $this->all();

            // Validate job details date relationships
            if (isset($data['job_details'])) {
                $jobDetails = $data['job_details'];

                // Validate hire_date <= start_date
                if (isset($jobDetails['hire_date']) && isset($jobDetails['start_date'])) {
                    try {
                        $hireDate = Carbon::parse($jobDetails['hire_date']);
                        $startDate = Carbon::parse($jobDetails['start_date']);

                        if ($hireDate->gt($startDate)) {
                            $validator->errors()->add(
                                'job_details.hire_date',
                                'Hire date cannot be after job start date'
                            );
                        }
                    } catch (\Exception $e) {
                        // Invalid date format will be caught by date rule
                    }
                }

                // Validate effective_date >= start_date (if provided)
                if (isset($jobDetails['start_date']) && isset($jobDetails['effective_date'])) {
                    try {
                        $startDate = Carbon::parse($jobDetails['start_date']);
                        $effectiveDate = Carbon::parse($jobDetails['effective_date']);

                        if ($effectiveDate->lt($startDate)) {
                            $validator->errors()->add(
                                'job_details.effective_date',
                                'Effective date cannot be before start date'
                            );
                        }
                    } catch (\Exception $e) {
                        // Invalid date format will be caught by date rule
                    }
                }
            }
        });
    }
}
