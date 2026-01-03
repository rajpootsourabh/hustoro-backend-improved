<?php

namespace App\Data;

class StageDefaults
{
    /**
     * Get default hiring stages (using your exact data)
     */
    public static function getDefaultHiringStages(): array
    {
        return [
            [
                'name' => 'Pre-Hire',
                'type' => 'hiring',
                'stage_order' => 1,
                'is_active' => true,
                'is_default' => true,
                'description' => 'Pre-hire documentation and screening stage',
                'documents' => [
                    ['document_code' => '1020', 'is_required' => true, 'document_order' => 1],
                    ['document_code' => '1021', 'is_required' => true, 'document_order' => 2],
                    ['document_code' => '1050', 'is_required' => true, 'document_order' => 3],
                    ['document_code' => '1060', 'is_required' => true, 'document_order' => 4],
                    ['document_code' => '1070', 'is_required' => true, 'document_order' => 5],
                    ['document_code' => '1204', 'is_required' => true, 'document_order' => 6]
                ]
            ],
            [
                'name' => 'Onboarding',
                'type' => 'onboarding',
                'stage_order' => 2,
                'is_active' => true,
                'is_default' => true,
                'description' => 'Employee onboarding and orientation stage',
                'documents' => [
                    ['document_code' => '1010', 'is_required' => true, 'document_order' => 1],
                    ['document_code' => '1201', 'is_required' => true, 'document_order' => 2],
                    ['document_code' => '1202', 'is_required' => true, 'document_order' => 3],
                    ['document_code' => '1203', 'is_required' => true, 'document_order' => 4],
                    ['document_code' => '1220', 'is_required' => true, 'document_order' => 5],
                    ['document_code' => '1530', 'is_required' => true, 'document_order' => 6],
                    ['document_code' => '1600', 'is_required' => true, 'document_order' => 7],
                    ['document_code' => '1720', 'is_required' => true, 'document_order' => 8],
                    ['document_code' => '1740', 'is_required' => true, 'document_order' => 9],
                    ['document_code' => '2900', 'is_required' => true, 'document_order' => 10],
                    ['document_code' => '4000', 'is_required' => true, 'document_order' => 11],
                    ['document_code' => 'I-9', 'is_required' => true, 'document_order' => 12],
                    ['document_code' => 'W-4', 'is_required' => true, 'document_order' => 13]
                ]
            ]
        ];
    }

    /**
     * Get default documents that should exist in system (based on your data)
     */
    public static function getDefaultDocuments(): array
    {
        return [
            [
                'code' => '1010',
                'name' => 'Employee Personal Action',
                'description' => 'Employee personal action form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '1020',
                'name' => 'Employment Application',
                'description' => 'Employment application form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '1021',
                'name' => 'Equal Employment Opportunity',
                'description' => 'Equal employment opportunity form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '1050',
                'name' => 'Skills Checklist',
                'description' => 'Skills checklist form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '1060',
                'name' => 'Request for Reference',
                'description' => 'Request for reference form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '1070',
                'name' => 'Background Check Authorization',
                'description' => 'Background check authorization form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '1201',
                'name' => 'Handbook Acknowledgement',
                'description' => 'Employee handbook acknowledgement form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '1202',
                'name' => 'Orientation Acknowledgement',
                'description' => 'Orientation acknowledgement form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '1203',
                'name' => 'Orientation Curriculum',
                'description' => 'Orientation curriculum form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '1204',
                'name' => 'Care Associate Availability',
                'description' => 'Care associate availability form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '1220',
                'name' => 'Abuse/Neglect Policy',
                'description' => 'Abuse and neglect policy acknowledgement',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '1530',
                'name' => 'Care Associate Schedule Acknowledgement',
                'description' => 'Care associate schedule acknowledgement form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '1600',
                'name' => 'Emergency Contact Information',
                'description' => 'Emergency contact information form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '1720',
                'name' => 'Hepatitis B Consent-Declination',
                'description' => 'Hepatitis B consent/declination form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '1740',
                'name' => 'Pre-Employment Drug Consent',
                'description' => 'Pre-employment drug test consent form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '2900',
                'name' => 'ID Agreement',
                'description' => 'Identification agreement form',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => '4000',
                'name' => 'Non-disclosure/Non-compete Agreement',
                'description' => 'Non-disclosure and non-compete agreement',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => 'I-9',
                'name' => 'I-9 Form',
                'description' => 'Employment Eligibility Verification (I-9 Form)',
                'is_fillable' => true,
                'is_active' => true
            ],
            [
                'code' => 'W-4',
                'name' => 'W-4 Form',
                'description' => 'Employee\'s Withholding Certificate (W-4 Form)',
                'is_fillable' => true,
                'is_active' => true
            ]
        ];
    }
}