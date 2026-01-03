<?php

namespace App\Services\Auth;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class RegistrationValidationService
{
    public function __construct(
        private PasswordService $passwordService
    ) {}

    public function validateRegistrationData(array $data): void
    {
        $this->validateRequiredFields($data);
        $this->validateStageType($data);
        $this->validateCustomStages($data);
        $this->validateUniqueness($data);
        $this->validatePasswordStrength($data['password']);
    }

    private function validateRequiredFields(array $data): void
    {
        $required = [
            'company_name',
            'company_website',
            'phone_number',
            'evaluating_website',
            'email',
            'password',
        ];

        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new \Exception("Required field '{$field}' is missing or empty");
            }
        }
    }

    private function validateStageType(array $data): void
    {
        if (isset($data['stage_type']) && !in_array($data['stage_type'], ['default', 'custom'])) {
            throw new \Exception("Invalid stage_type. Must be 'default' or 'custom'");
        }
    }

    private function validateCustomStages(array $data): void
    {
        if (($data['stage_type'] ?? 'default') === 'custom' && !empty($data['stages'])) {
            $this->validateStagesData($data['stages']);
        }
    }

    private function validateStagesData(array $stages): void
    {
        if (!is_array($stages) || count($stages) === 0) {
            throw new \Exception('Custom stages are required when stage_type is "custom"');
        }

        foreach ($stages as $index => $stage) {
            if (empty($stage['name'])) {
                throw new \Exception("Stage {$index}: Name is required");
            }

            if (isset($stage['type']) && !in_array($stage['type'], ['hiring', 'onboarding', 'offboarding'])) {
                throw new \Exception("Stage {$index}: Invalid type. Must be hiring, onboarding, or offboarding");
            }

            if (!isset($stage['order']) || !is_numeric($stage['order'])) {
                throw new \Exception("Stage {$index}: Order is required and must be a number");
            }

            $this->validateStageDocuments($stage, $index);
        }
    }

    private function validateStageDocuments(array $stage, int $stageIndex): void
    {
        if (isset($stage['documents']) && is_array($stage['documents'])) {
            foreach ($stage['documents'] as $docIndex => $doc) {
                if (empty($doc['code'])) {
                    throw new \Exception("Stage {$stageIndex}, Document {$docIndex}: code is required");
                }

                if (!isset($doc['isRequired']) || !is_bool($doc['isRequired'])) {
                    throw new \Exception("Stage {$stageIndex}, Document {$docIndex}: isRequired must be boolean");
                }

                if (!isset($doc['order']) || !is_numeric($doc['order'])) {
                    throw new \Exception("Stage {$stageIndex}, Document {$docIndex}: order is required and must be a number");
                }
            }
        }
    }

    private function validateUniqueness(array $data): void
    {
        if (Company::where('name', $data['company_name'])->exists()) {
            throw new \Exception('Company name "' . $data['company_name'] . '" already exists');
        }

        if (User::where('email', $data['email'])->exists()) {
            throw new \Exception('Email "' . $data['email'] . '" is already registered');
        }
    }

    private function validatePasswordStrength(string $password): void
    {
        $this->passwordService->validatePasswordStrength($password);
    }
}