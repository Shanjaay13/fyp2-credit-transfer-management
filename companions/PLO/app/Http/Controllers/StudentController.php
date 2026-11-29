<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Student;
use App\Models\Programme;


class StudentController extends Controller
{
    /**
     * Search for students by ID or name
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function search(Request $request)
    {
        $request->validate([
            'query' => 'required|string|min:2'
        ]);

        try {
            $query = $request->input('query');

            $students = Student::where('student_id', 'like', "%$query%")
                ->orWhere('student_name', 'like', "%$query%")
                ->orderBy('student_id')
                ->limit(10)
                ->get(['id', 'student_id', 'student_name']);

            return response()->json($students);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error searching students',
                'error' => $e->getMessage()
            ], 500);
        }
    }
	
	 
}
