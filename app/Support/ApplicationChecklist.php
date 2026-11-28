<?php

namespace App\Support;

class ApplicationChecklist
{
    public const VERSION = 'RU-ADM-FR-018-v2.1';

    public static function items(): array
    {
        return [
            'signed_application' => ['group' => 'Registration', 'label' => 'Duly signed application form and payment schedule', 'mandatory' => true],
            'passport_photos' => ['group' => 'Registration', 'label' => 'Two recent passport-sized photographs', 'mandatory' => false],
            'applicant_identity' => ['group' => 'Registration', 'label' => 'Applicant identity-card copy', 'mandatory' => false],
            'parent_identity' => ['group' => 'Registration', 'label' => 'Parent identity-card copy', 'mandatory' => false],
            'entry_requirements' => ['group' => 'Registration', 'label' => 'Student entry-requirements assessment and approval', 'mandatory' => true],
            'school_leaving' => ['group' => 'Academic qualifications', 'label' => 'Certified school-leaving certificate', 'mandatory' => false],
            'certified_transcripts' => ['group' => 'Academic qualifications', 'label' => 'Certified transcripts, results and certificates, including required reverse sides', 'mandatory' => true],
            'spm' => ['group' => 'Academic qualifications', 'label' => 'SPM / O Level results where applicable', 'mandatory' => false],
            'uec' => ['group' => 'Academic qualifications', 'label' => 'UEC results where applicable', 'mandatory' => false],
            'pre_university_diploma' => ['group' => 'Academic qualifications', 'label' => 'STPM / A Level / Foundation / Diploma certificate and transcript', 'mandatory' => false],
            'degree' => ['group' => 'Academic qualifications', 'label' => 'Bachelor degree certificates and transcripts where applicable', 'mandatory' => false],
            'other_qualifications' => ['group' => 'Academic qualifications', 'label' => 'Other qualifications or confirmation none apply', 'mandatory' => false],
            'english' => ['group' => 'Academic qualifications', 'label' => 'English-language proficiency evidence or documented exemption', 'mandatory' => false],
            'application_fee' => ['group' => 'Payments', 'label' => 'Application fee paid and verified', 'mandatory' => true],
            'first_installment' => ['group' => 'Payments', 'label' => 'First installment paid and verified', 'mandatory' => true],
            'offer_letter' => ['group' => 'Admissions', 'label' => 'Letter of Offer', 'mandatory' => true],
            'acceptance_schedule' => ['group' => 'Admissions', 'label' => 'Letter of Acceptance and payment schedule', 'mandatory' => true],
        ];
    }
}
