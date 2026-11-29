<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Module;
use App\Models\Semester;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use App\Models\Programme;

class ModuleController extends Controller
{
    public function index()
    {
        $lecturerId = Auth::guard('lecturer')->id();
        $modules = Module::where('lect_id', $lecturerId)->orderBy('id', 'desc')->get();

        return view('modules.index', compact('modules'));
    }

    public function create()
    {
       
        $semesters = Semester::orderBy('id')->get();
        $programmes = Programme::orderBy('full_name')->get();
        return view('modules.create', compact('semesters', 'programmes'));
    }

    public function store(Request $request)
    {
        // Validate form input
        $validator = Validator::make($request->all(), [
            'm_name' => 'required|string|max:255',
            'm_code' => 'required|string|max:50',
            'semester_id' => 'required|exists:semesters,id',
            'no_ass' => 'required|integer|min:1|max:5',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            // Check if module with the same code exists in the selected semester
            $existingModule = Module::where('module_code', $request->m_code)
                ->where('semester_id', $request->semester_id)
                ->first();

            if ($existingModule) {
                return redirect()->back()
                    ->with('error_message', 'Module code already exists for the selected semester')
                    ->withInput();
            }

            // Create the module
            $module = Module::create([
                'module_code' => $request->m_code,
                'module_name' => $request->m_name,
                'semester_id' => $request->semester_id,
                'num_assessments' => $request->no_ass,
                'lect_id' => Auth::guard('lecturer')->id(),
            ]);

            // Store module in session (for multi-step module creation flow)
            Session::put('current_module', [
                'id' => $module->id,
                'code' => $module->module_code,
                'num_assessments' => $module->num_assessments,
                'current_module_id' => $module->id
            ]);


            // Redirect to the assessments page
            return redirect()->route('assessments.create', ['module_id' => $module->id]);
        } catch (\Exception $e) {
            return redirect()->back()->with('error_message', 'An unexpected error occurred while creating the module.');
        }
    }

    public function destroy(Module $module)
    {
        $module->delete();
        return redirect()->back()->with('success', 'Module deleted successfully');
    }
}
