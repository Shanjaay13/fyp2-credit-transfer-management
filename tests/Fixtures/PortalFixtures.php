<?php

namespace Tests\Fixtures;

use App\Models\User;
use App\Models\Role;
use App\Models\SpecialStatus;
use App\Models\MqaClassification;
use App\Models\Module;
use App\Models\StudyPlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class PortalFixtures extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Roles
        Role::firstOrCreate(['id' => 1], ['name' => 'System Administrator']);
        Role::firstOrCreate(['id' => 2], ['name' => 'Dean / Program Director']);
        Role::firstOrCreate(['id' => 3], ['name' => 'Lecturer']);
        Role::firstOrCreate(['id' => 4], ['name' => 'Student']);
        Role::firstOrCreate(['id' => 5], ['name' => 'Administration Officer']);
        Role::firstOrCreate(['id' => 6], ['name' => 'Credit Transfer & Admissions Administrator']);

        // 2. Special Statuses
        SpecialStatus::firstOrCreate(['id' => 1], ['name' => 'Credit Transfer (CT)']);
        SpecialStatus::firstOrCreate(['id' => 2], ['name' => 'International Student']);
        SpecialStatus::firstOrCreate(['id' => 3], ['name' => 'Exchange Student']);
        SpecialStatus::firstOrCreate(['id' => 4], ['name' => 'Direct Entry']);

        // 3. MQA Classifications
        MqaClassification::firstOrCreate(['id' => 1], ['name' => 'Compulsory Modules', 'min_credits' => 8]);
        MqaClassification::firstOrCreate(['id' => 2], ['name' => 'Core Modules', 'min_credits' => 30]);
        MqaClassification::firstOrCreate(['id' => 3], ['name' => 'Discipline Modules', 'min_credits' => 36]);
        MqaClassification::firstOrCreate(['id' => 4], ['name' => 'Industry Training', 'min_credits' => 10]);
        MqaClassification::firstOrCreate(['id' => 5], ['name' => 'Elective Modules', 'min_credits' => 6]);

        if (\Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql') {
            \Illuminate\Support\Facades\DB::statement('ALTER SEQUENCE mqa_classifications_id_seq RESTART WITH 6');
        }

        // 3.5 Academic Programs & Intake Cohorts
        \App\Models\Program::create([
            'code' => 'BAI',
            'name' => 'Bachelor of Artificial Intelligence (Hons)',
            'level' => 'Bachelor Degree',
            'department' => 'School of Computer Science',
            'total_required_credits' => 90
        ]);
        \App\Models\Program::create([
            'code' => 'DIT',
            'name' => 'Diploma in Information Technology',
            'level' => 'Diploma',
            'department' => 'School of Computer Science',
            'total_required_credits' => 84
        ]);
        \App\Models\Program::create([
            'code' => 'DCS',
            'name' => 'Diploma in Computer Science',
            'level' => 'Diploma',
            'department' => 'School of Computer Science',
            'total_required_credits' => 84
        ]);

        $cohorts = [
            ['code' => 'Sept-24', 'name' => 'September 2024 Intake', 'intake_month' => 'September', 'year' => 2024],
            ['code' => 'Jan-25', 'name' => 'January 2025 Intake', 'intake_month' => 'January', 'year' => 2025],
            ['code' => 'May-25', 'name' => 'May 2025 Intake', 'intake_month' => 'May', 'year' => 2025],
            ['code' => 'Sept-25', 'name' => 'September 2025 Intake', 'intake_month' => 'September', 'year' => 2025],
            ['code' => 'Jan-26', 'name' => 'January 2026 Intake', 'intake_month' => 'January', 'year' => 2026],
            ['code' => 'May-26', 'name' => 'May 2026 Intake', 'intake_month' => 'May', 'year' => 2026],
            ['code' => 'Sept-26', 'name' => 'September 2026 Intake', 'intake_month' => 'September', 'year' => 2026],
        ];
        foreach ($cohorts as $c) {
            \App\Models\IntakeCohort::create($c);
        }

        // 4. Modules
        $modulesData = [
            // Compulsory Modules (8 credits total needed)
            ['module_code' => 'MPU3113', 'module_name' => 'Hubungan Etnik', 'credit_hours' => 3, 'classification_id' => 1, 'prerequisite_module_id' => null],
            ['module_code' => 'MPU3123', 'module_name' => 'Tamadun Islam dan Tamadun Asia', 'credit_hours' => 3, 'classification_id' => 1, 'prerequisite_module_id' => null],
            ['module_code' => 'MPU3132', 'module_name' => 'Moral Education', 'credit_hours' => 2, 'classification_id' => 1, 'prerequisite_module_id' => null],

            // Core Modules
            ['module_code' => 'BAI21273', 'module_name' => 'Programming Fundamentals', 'credit_hours' => 3, 'classification_id' => 2, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI21283', 'module_name' => 'Object Oriented Programming', 'credit_hours' => 3, 'classification_id' => 2, 'prerequisite_module_id' => null], // updated later with prereq
            ['module_code' => 'BAI21293', 'module_name' => 'Data Structures & Algorithms', 'credit_hours' => 3, 'classification_id' => 2, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI21263', 'module_name' => 'Database Systems', 'credit_hours' => 3, 'classification_id' => 2, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI21113', 'module_name' => 'Machine Learning Basics', 'credit_hours' => 3, 'classification_id' => 2, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI21123', 'module_name' => 'Data Mining Techniques', 'credit_hours' => 3, 'classification_id' => 2, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI21173', 'module_name' => 'Advanced Statistics', 'credit_hours' => 3, 'classification_id' => 2, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI21183', 'module_name' => 'Neural Networks', 'credit_hours' => 3, 'classification_id' => 2, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI21143', 'module_name' => 'Deep Learning Fundamentals', 'credit_hours' => 3, 'classification_id' => 2, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI21243', 'module_name' => 'Ethical AI', 'credit_hours' => 3, 'classification_id' => 2, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI21253', 'module_name' => 'Software Engineering', 'credit_hours' => 3, 'classification_id' => 2, 'prerequisite_module_id' => null],

            // Discipline Modules
            ['module_code' => 'BAI21133', 'module_name' => 'Natural Language Processing', 'credit_hours' => 4, 'classification_id' => 3, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI21153', 'module_name' => 'Computer Vision', 'credit_hours' => 4, 'classification_id' => 3, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI21193', 'module_name' => 'Generative AI', 'credit_hours' => 4, 'classification_id' => 3, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI21203', 'module_name' => 'Big Data Analytics', 'credit_hours' => 4, 'classification_id' => 3, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI22014', 'module_name' => 'Reinforcement Learning', 'credit_hours' => 4, 'classification_id' => 3, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI22024', 'module_name' => 'AI Agents & Systems', 'credit_hours' => 4, 'classification_id' => 3, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI22034', 'module_name' => 'Pattern Recognition', 'credit_hours' => 4, 'classification_id' => 3, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI22044', 'module_name' => 'Knowledge Engineering', 'credit_hours' => 4, 'classification_id' => 3, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI22054', 'module_name' => 'Cognitive Science', 'credit_hours' => 4, 'classification_id' => 3, 'prerequisite_module_id' => null],

            // Industry Training
            ['module_code' => 'BAI21163', 'module_name' => 'Intern Project', 'credit_hours' => 10, 'classification_id' => 4, 'prerequisite_module_id' => null],

            // Elective Modules
            ['module_code' => 'BAI21213', 'module_name' => 'Cloud Computing', 'credit_hours' => 3, 'classification_id' => 5, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI21223', 'module_name' => 'Web Security', 'credit_hours' => 3, 'classification_id' => 5, 'prerequisite_module_id' => null],
            ['module_code' => 'BAI21233', 'module_name' => 'Robotics', 'credit_hours' => 3, 'classification_id' => 5, 'prerequisite_module_id' => null],
        ];

        foreach ($modulesData as $data) {
            Module::create($data);
        }

        // Set prerequisite module rules
        $progFund = Module::where('module_code', 'BAI21273')->first();
        $oop = Module::where('module_code', 'BAI21283')->first();
        if ($progFund && $oop) {
            $oop->update(['prerequisite_module_id' => $progFund->id]);
        }

        $ml = Module::where('module_code', 'BAI21113')->first();
        $dl = Module::where('module_code', 'BAI21143')->first();
        if ($ml && $dl) {
            $dl->update(['prerequisite_module_id' => $ml->id]);
        }

        // 5. Study Plans
        $planA = StudyPlan::create([
            'track' => 'Intake A',
            'year' => 2026,
            'program_code' => 'BAI',
            'is_active' => true
        ]);

        $planB = StudyPlan::create([
            'track' => 'Intake B',
            'year' => 2026,
            'program_code' => 'BAI',
            'is_active' => true
        ]);

        // Link modules to Study Plan A
        $planAModules = [
            'MPU3113' => 1, 'BAI21273' => 1, 'BAI21263' => 1,
            'MPU3123' => 2, 'BAI21283' => 2, 'BAI21293' => 2,
            'MPU3132' => 3, 'BAI21113' => 3, 'BAI21123' => 3, 'BAI21173' => 3,
            'BAI21143' => 4, 'BAI21183' => 4, 'BAI21213' => 4, 'BAI21223' => 4,
            'BAI21133' => 5, 'BAI21153' => 5, 'BAI21243' => 5, 'BAI21253' => 5,
            'BAI21193' => 6, 'BAI21203' => 6, 'BAI22014' => 6, 'BAI22024' => 6,
            'BAI21163' => 7,
        ];

        foreach ($planAModules as $code => $sem) {
            $mod = Module::where('module_code', $code)->first();
            if ($mod) {
                $planA->modules()->attach($mod->id, ['semester_no' => $sem]);
            }
        }

        // Link modules to Study Plan B
        $planBModules = [
            'MPU3113' => 1, 'BAI21273' => 1, 'BAI21263' => 1, 'MPU3132' => 1,
            'MPU3123' => 2, 'BAI21283' => 2, 'BAI21293' => 2,
            'BAI21113' => 3, 'BAI21123' => 3, 'BAI21173' => 3,
            'BAI21143' => 4, 'BAI21183' => 4, 'BAI21223' => 4,
            'BAI21133' => 5, 'BAI21153' => 5, 'BAI21253' => 5,
            'BAI21193' => 6, 'BAI21203' => 6, 'BAI21213' => 6,
            'BAI21163' => 7,
        ];

        foreach ($planBModules as $code => $sem) {
            $mod = Module::where('module_code', $code)->first();
            if ($mod) {
                $planB->modules()->attach($mod->id, ['semester_no' => $sem]);
            }
        }

        // 6. Users (Admins, Dean/PDs, Lecturers, Students)
        User::create([
            'name' => 'System Administrator',
            'email' => 'admin@gmail.com',
            'password' => Hash::make('password'),
            'role_id' => 1,
        ]);

        User::create([
            'name' => 'Faculty Dean',
            'email' => 'dean@gmail.com',
            'staff_position' => 'dean',
            'password' => Hash::make('password'),
            'role_id' => 2,
        ]);

        User::create([
            'name' => 'Program Director',
            'email' => 'pd@gmail.com',
            'password' => Hash::make('password'),
            'role_id' => 2,
        ]);

        User::create([
            'name' => 'Dr. Aris Thorne',
            'email' => 'lecturer@gmail.com',
            'password' => Hash::make('password'),
            'role_id' => 3,
        ]);

        User::create([
            'name' => 'Academic Administration Officer',
            'email' => 'officer@gmail.com',
            'password' => Hash::make('password'),
            'role_id' => 5,
        ]);

        User::create([
            'name' => 'Admissions & Credit Transfer Office (SAS)',
            'email' => 'admissions@gmail.com',
            'password' => Hash::make('password'),
            'role_id' => 6,
        ]);

        // Student 1: Normal
        $s1 = User::create([
            'student_id' => 'BAI2026001',
            'name' => 'Shanjaay A/L Sivaniswaran',
            'email' => 'shanjaay@student.com',
            'password' => Hash::make('password'),
            'role_id' => 4,
            'student_type' => 'Normal',
            'intake_type' => 'Intake A',
            'program_code' => 'BAI',
            'current_semester' => 4,
            'intake_semester' => 'Sept-24',
            'study_plan_id' => $planA->id
        ]);

        // Student 2: Credit Transfer
        $s2 = User::create([
            'student_id' => 'BAI2026002',
            'name' => 'Dhiviyan Pillai',
            'email' => 'dhiviyan@student.com',
            'password' => Hash::make('password'),
            'role_id' => 4,
            'student_type' => 'Credit Transfer',
            'intake_type' => 'Intake B',
            'special_status_id' => 1, // Credit Transfer
            'credit_transfer_status' => 'pending',
            'program_code' => 'BAI',
            'current_semester' => 2,
            'intake_semester' => 'Jan-25',
            'study_plan_id' => $planB->id
        ]);

        // Student 3: International
        $s3 = User::create([
            'student_id' => 'BAI2026003',
            'name' => 'Muhammad Haziq Bin Razak',
            'email' => 'haziq@student.com',
            'password' => Hash::make('password'),
            'role_id' => 4,
            'student_type' => 'International',
            'intake_type' => 'Intake A',
            'special_status_id' => 2, // International Student
            'credit_transfer_status' => 'pending',
            'program_code' => 'BAI',
            'current_semester' => 1,
            'intake_semester' => 'May-25',
            'study_plan_id' => $planA->id
        ]);

        // Student 4: Exchange
        $s4 = User::create([
            'student_id' => 'BAI2026004',
            'name' => 'Aisha Tan',
            'email' => 'aisha@student.com',
            'password' => Hash::make('password'),
            'role_id' => 4,
            'student_type' => 'Exchange',
            'intake_type' => 'Intake B',
            'special_status_id' => 3, // Exchange Student
            'credit_transfer_status' => 'pending',
            'program_code' => 'BAI',
            'current_semester' => 3,
            'intake_semester' => 'Sept-25',
            'study_plan_id' => $planB->id
        ]);

        // Student 5: Direct Entry
        $s5 = User::create([
            'student_id' => 'BAI2026005',
            'name' => 'Samuel Lee Jun Wei',
            'email' => 'samuel@student.com',
            'password' => Hash::make('password'),
            'role_id' => 4,
            'student_type' => 'Direct Entry',
            'intake_type' => 'Intake A',
            'special_status_id' => 4, // Direct Entry
            'credit_transfer_status' => 'pending',
            'program_code' => 'BAI',
            'current_semester' => 3,
            'intake_semester' => 'Jan-26',
            'study_plan_id' => $planA->id
        ]);

        // 7. Seed Sample Academic Records (Results/Grades for Student Competence & Progress Tab)
        $modMap = Module::all()->keyBy('module_code');

        // Shanjaay (Sem 4) Academic History
        $s1Records = [
            ['code' => 'MPU3113', 'grade' => 'A',  'pts' => 4.00, 'sem' => 'Sept 2024'],
            ['code' => 'BAI21273', 'grade' => 'A',  'pts' => 4.00, 'sem' => 'Sept 2024'],
            ['code' => 'BAI21263', 'grade' => 'A-', 'pts' => 3.67, 'sem' => 'Sept 2024'],
            ['code' => 'MPU3132', 'grade' => 'A',  'pts' => 4.00, 'sem' => 'Sept 2024'],
            ['code' => 'MPU3123', 'grade' => 'B+', 'pts' => 3.33, 'sem' => 'Jan 2025'],
            ['code' => 'BAI21283', 'grade' => 'A',  'pts' => 4.00, 'sem' => 'Jan 2025'],
            ['code' => 'BAI21293', 'grade' => 'A-', 'pts' => 3.67, 'sem' => 'Jan 2025'],
            ['code' => 'BAI21113', 'grade' => 'A',  'pts' => 4.00, 'sem' => 'May 2025'],
            ['code' => 'BAI21123', 'grade' => 'B+', 'pts' => 3.33, 'sem' => 'May 2025'],
            ['code' => 'BAI21173', 'grade' => 'A',  'pts' => 4.00, 'sem' => 'May 2025'],
        ];
        foreach ($s1Records as $r) {
            if (isset($modMap[$r['code']])) {
                \App\Models\AcademicRecord::create([
                    'student_id' => $s1->id,
                    'module_id' => $modMap[$r['code']]->id,
                    'grade' => $r['grade'],
                    'grade_points' => $r['pts'],
                    'completion_semester' => $r['sem'],
                    'is_latest_passing_attempt' => true,
                ]);
            }
        }

        // Dhiviyan (Credit Transfer student) Academic History & Transfer Exemptions
        $s2Records = [
            ['code' => 'MPU3113', 'grade' => 'EX', 'pts' => 4.00, 'sem' => 'Credit Transfer'],
            ['code' => 'BAI21273', 'grade' => 'EX', 'pts' => 4.00, 'sem' => 'Credit Transfer'],
            ['code' => 'BAI21263', 'grade' => 'EX', 'pts' => 4.00, 'sem' => 'Credit Transfer'],
            ['code' => 'MPU3123', 'grade' => 'A',  'pts' => 4.00, 'sem' => 'Jan 2025'],
            ['code' => 'BAI21283', 'grade' => 'A-', 'pts' => 3.67, 'sem' => 'Jan 2025'],
        ];
        foreach ($s2Records as $r) {
            if (isset($modMap[$r['code']])) {
                \App\Models\AcademicRecord::create([
                    'student_id' => $s2->id,
                    'module_id' => $modMap[$r['code']]->id,
                    'grade' => $r['grade'],
                    'grade_points' => $r['pts'],
                    'completion_semester' => $r['sem'],
                    'is_latest_passing_attempt' => true,
                ]);
            }
        }
    }
}
