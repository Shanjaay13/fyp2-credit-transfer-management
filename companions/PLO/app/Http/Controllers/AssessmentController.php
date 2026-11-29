<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Module;
use App\Models\Assessment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use League\CommonMark\Extension\SmartPunct\EllipsesParser;

class AssessmentController extends Controller
{
    public function create($module_id)
    {
        $module = Module::with('assessments')->findOrFail($module_id);

        // Verify module belongs to current lecturer
        if ($module->lect_id != Auth::guard('lecturer')->id()) {
            abort(403, 'Unauthorized action.');
        }

        return view('assessments.create', compact('module'));
    }
    public function store(Request $request, $module_id)
    {
        // Validate the request
        $validated = $request->validate([
            'assessment_name' => 'required|array',
            'assessment_name.*' => 'required|string|max:255',
            'weightage' => 'required|array',
            'weightage.*' => 'required|integer|min:1|max:100',
            'is_final' => 'nullable|array',
            'is_final.*' => 'nullable|boolean',
        ]);

        // Check if total weightage is 100%
        if (array_sum($request->weightage) !== 100) {
            return back()->with('error', 'Total weightage must be exactly 100%')
                ->withInput();
        }

        DB::beginTransaction();

        try {
            $module = Module::findOrFail($module_id);

            // Verify module belongs to current lecturer
            if ($module->lect_id != Auth::guard('lecturer')->id()) {
                abort(403, 'Unauthorized action.');
            }

            // Delete existing assessments for this module
            // Assessment::where('module_id', $module_id)->delete();

            // Create new assessments
            /*foreach ($request->assessment_name as $index => $name) {
                $isFinal = isset($request->is_final[$index]) && $request->is_final[$index] == 1;

                Assessment::create([
                    'module_id' => $module_id,
                    'assessment_name' => $name,
                    'weightage' => $request->weightage[$index],
                    'is_final' => $isFinal
                ]);
            }*/


            $exist = Assessment::where('module_id', $module_id)->get();

            if ($exist->isEmpty()) {
                // No existing assessments → create all
                foreach ($request->assessment_name as $index => $name) {
                    $isFinal = isset($request->is_final[$index]) && $request->is_final[$index] == 1;

                    Assessment::create([
                        'module_id' => $module_id,
                        'assessment_name' => $name,
                        'weightage' => $request->weightage[$index],
                        'is_final' => $isFinal
                    ]);
                }
            } else {
                // Update existing ones (by id if provided)
                foreach ($request->assessment_name as $index => $name) {
                    $isFinal = isset($request->is_final[$index]) && $request->is_final[$index] == 1;

                    // If the request has assessment_id (hidden input in form), update it
                    if (!empty($request->assessment_id[$index])) {
                        Assessment::where('id', $request->assessment_id[$index])
                            ->update([
                                'assessment_name' => $name,
                                'weightage' => $request->weightage[$index],
                                'is_final' => $isFinal
                            ]);
                    }
                }
            }



            DB::commit();

            return redirect()->route('mapping.create', $module)
                ->with('success', 'Assessments saved successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to save assessments: ' . $e->getMessage())
                ->withInput();
        }
    }
}
