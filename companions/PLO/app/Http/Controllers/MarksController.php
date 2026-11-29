<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\Assessment;
use App\Models\Student;
use App\Models\Result;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MarksController extends Controller
{
    public function show($module_id)
    {
        try {
            $lecturerId = Auth::guard('lecturer')->id();

            $module = Module::where('id', $module_id)
                ->where('lect_id', $lecturerId)
                ->firstOrFail();

            $assessments = Assessment::where('module_id', $module_id)
                ->orderBy('created_at')
                ->get();

            $students = Student::whereHas('results.assessment', function ($query) use ($module_id) {
                $query->where('module_id', $module_id);
            })
            ->with(['results' => function ($query) use ($module_id) {
                $query->whereHas('assessment', function ($q) use ($module_id) {
                    $q->where('module_id', $module_id);
                })->with('assessment');
            }])
            ->orderBy('student_id')
            ->get();

            return view('modules.display-results', compact('module', 'assessments', 'students'));
        } catch (\Exception $e) {
            Log::error('Error displaying results', [
                'module_id' => $module_id,
                'error' => $e->getMessage()
            ]);
            return back()->with('error', 'Failed to load results: ' . $e->getMessage());
        }
    }

    public function edit($module_id)
    {
        try {
            $lecturerId = Auth::guard('lecturer')->id();

            $module = Module::where('id', $module_id)
                ->where('lect_id', $lecturerId)
                ->firstOrFail();

            $assessments = Assessment::where('module_id', $module_id)
                ->orderBy('created_at')
                ->get();

            $students = Student::whereHas('results', function ($query) use ($module_id) {
                $query->whereHas('assessment', function ($q) use ($module_id) {
                    $q->where('module_id', $module_id);
                });
            })
            ->with(['results' => function ($query) use ($module_id) {
                $query->whereHas('assessment', function ($q) use ($module_id) {
                    $q->where('module_id', $module_id);
                })->with('assessment');
            }])
            ->orderBy('student_id')
            ->get();

            $allStudents = Student::orderBy('student_id')->get();

            return view('modules.edit-marks', compact('module', 'assessments', 'students', 'allStudents'));
        } catch (\Exception $e) {
            Log::error('Error loading edit marks page', [
                'module_id' => $module_id,
                'error' => $e->getMessage()
            ]);
            return back()->with('error', 'Failed to load edit page: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $module_id)
    {
        $request->validate([
            'students.*.student_id' => 'required|string',
            'students.*.student_name' => 'required|string',
            'students.*.assessments.*.o_marks' => 'nullable|numeric|min:0',
            'students.*.assessments.*.w_marks' => 'nullable|numeric|min:0',
            'new_students.*.student_id' => 'nullable|string',
            'new_students.*.student_name' => 'nullable|string',
        ]);

        DB::beginTransaction();

        try {
            // Update existing students
            if ($request->has('students')) {
                foreach ($request->students as $studentId => $data) {
                    Student::where('id', $studentId)->update([
                        'student_id' => $data['student_id'],
                        'student_name' => $data['student_name'],
                    ]);

                    if (isset($data['assessments'])) {
                        foreach ($data['assessments'] as $assessmentId => $marks) {
                            Result::updateOrCreate(
                                [
                                    'std_id' => $studentId,
                                    'assessment_id' => $assessmentId,
                                ],
                                [
                                    'o_marks' => $marks['o_marks'] ?? 0,
                                    'w_marks' => $marks['w_marks'] ?? 0,
                                ]
                            );
                        }
                    }
                }
            }

            // Handle new students
            if ($request->has('new_students')) {
                foreach ($request->new_students as $data) {
                    // Skip empty entries
                    if (empty($data['student_id']) && empty($data['student_name'])) {
                        continue;
                    }

                    if (isset($data['student_db_id']) && !empty($data['student_db_id'])) {
                        $student = Student::find($data['student_db_id']);
                    } else {
                        $student = Student::create([
                            'student_id' => $data['student_id'],
                            'student_name' => $data['student_name'],
                        ]);
                    }

                    if (isset($data['assessments'])) {
                        foreach ($data['assessments'] as $assessmentId => $marks) {
                            Result::updateOrCreate(
                                [
                                    'std_id' => $student->id,
                                    'assessment_id' => $assessmentId,
                                ],
                                [
                                    'o_marks' => $marks['o_marks'] ?? 0,
                                    'w_marks' => $marks['w_marks'] ?? 0,
                                ]
                            );
                        }
                    }
                }
            }

            DB::commit();
            return redirect()->route('marks.show', $module_id)
                ->with('success', 'Marks updated successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating marks', [
                'module_id' => $module_id,
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to update marks: ' . $e->getMessage());
        }
    }

    public function destroy(Request $request, $module_id)
    {
        try {
            $studentId = $request->input('student_id');
            
            // Delete results for this student in this module
            Result::whereHas('assessment', function ($query) use ($module_id) {
                $query->where('module_id', $module_id);
            })
            ->where('std_id', $studentId)
            ->delete();

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('Error deleting student results', [
                'module_id' => $module_id,
                'student_id' => $request->input('student_id'),
                'error' => $e->getMessage()
            ]);
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
