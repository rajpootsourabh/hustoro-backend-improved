<?php

namespace App\Http\Requests\Api\V1\Employee;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Basic employee info
            'first_name' => 'required|string|max:191',
            'last_name' => 'required|string|max:191',
            'email' => 'required|email|max:191|unique:users,email',
            'personal_email' => 'required|email|max:191|unique:employees,personal_email',
            'phone' => 'nullable|string|max:20',
            'employee_code' => 'nullable|string|max:191|unique:employees,employee_code',
            'profile_image' => 'nullable|string|max:191',
            'middle_name' => 'nullable|string|max:191',
            'preferred_name' => 'nullable|string|max:191',
            
            // Job details
            'job_title' => 'required|string|max:191',
            'department' => 'required|string|max:191',
            'division' => 'nullable|string|max:191',
            'employment_type' => 'required|in:full_time,part_time,contract,intern',
            'workplace' => 'required|in:onsite,hybrid,remote',
            'work_location' => 'required|string|max:191',
            'manager_id' => 'nullable|exists:employees,id',
            'start_date' => 'required|date',
            'effective_date' => 'nullable|date',
            'work_schedule' => 'nullable|string|max:191',
            
            // Personal details
            'gender' => 'nullable|in:male,female,other',
            'birthdate' => 'nullable|date',
            'marital_status' => 'nullable|in:single,married,divorced,widowed',
            'nationality' => 'nullable|string|max:191',
            'country' => 'nullable|string|max:191',
            'address' => 'nullable|string',
            'social_media' => 'nullable|array',
            
            // Compensation details
            'salary' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:10',
            'pay_frequency' => 'nullable|in:monthly,biweekly,weekly,annual',
            'bank_name' => 'nullable|string|max:191',
            'account_number' => 'nullable|string|max:191',
            'iban' => 'nullable|string|max:191',
            'tax_id' => 'nullable|string|max:191',
            
            // Experience details
            'education' => 'nullable|array',
            'work_experience' => 'nullable|array',
            'skills' => 'nullable|array',
            'languages' => 'nullable|array',
            'certifications' => 'nullable|array',
            'resume' => 'nullable|string|max:191',
            
            // Emergency contacts
            'emergency_contacts' => 'nullable|array',
            'emergency_contacts.*.contact_name' => 'required_with:emergency_contacts|string|max:191',
            'emergency_contacts.*.contact_phone' => 'required_with:emergency_contacts|string|max:191',
            'emergency_contacts.*.relationship' => 'required_with:emergency_contacts|string|max:191',
            'emergency_contacts.*.address' => 'nullable|string|max:191',
            'emergency_contacts.*.is_primary' => 'nullable|boolean',
            
            // Legal documents
            'legal_documents' => 'nullable|array',
            'legal_documents.*.document_type' => 'required_with:legal_documents|string|max:191',
            'legal_documents.*.document_name' => 'required_with:legal_documents|string|max:191',
            'legal_documents.*.document_path' => 'required_with:legal_documents|string|max:191',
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
}