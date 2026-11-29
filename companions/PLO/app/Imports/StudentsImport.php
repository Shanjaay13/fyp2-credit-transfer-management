<?php

namespace App\Imports;

use App\Models\Student;
use App\Models\Semester;
use App\Models\Programme;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Illuminate\Support\Facades\Log;

class StudentsImport implements ToModel, WithHeadingRow, WithValidation
{
    /**
     * Map each row to a Student model.
     */
    public function model(array $row)
    {
        // Find the semester by name
        $semester = Semester::where('name', $row['semester'])->first();

        if (!$semester) {
            // Optional: skip row or throw error if semester not found
            Log::warning("Semester '{$row['semester']}' not found for student {$row['student_id']}");
            return null; // skip importing this row
        }
		
		// Find the programme by name
		$programme = Programme::where('id', $row['programme'])->first();
		if (!$programme) {
			Log::warning("Programme '{$row['programme']}' not found for student {$row['student_id']}");
			return null; // skip importing this row
		}

        // Check if this student already exists
		$existingStudent = Student::where('student_id', $row['student_id'])->first();

		if ($existingStudent) {
			// Skip this specific student, continue others
			Log::info("Student {$row['student_id']} already exists. Skipping...");
			return null; // Laravel Excel will ignore this row and continue
		}
		
		$studentId = isset($row['student_id']) ? (string) $row['student_id'] : '';
        $studentId = trim($studentId);

		// Import new student
		return new Student([
			'student_id'   => $studentId,
			'student_name' => $row['student_name'],
			'programme'    => $row['programme'],
			'semester_id'  => $semester->id,
		]);
    }

    /**
     * Optional: Add validation rules for each row.
     */
    public function rules(): array
    {
        return [
           // 'student_id'   => 'required|unique:students,student_id',
			'student_id'   => 'required',
            'student_name' => 'required|string|max:255',
            'programme'    => 'required|string|max:255',
            'semester'     => 'required|string|exists:semesters,name', // validate semester name
        ];
    }
}