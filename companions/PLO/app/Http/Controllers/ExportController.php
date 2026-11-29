<?php

namespace App\Http\Controllers;

use App\Exports\AnalysisExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Auth;
use App\Models\Module;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    public function export($module_id)
    {
        $lecturerId = Auth::guard('lecturer')->id();
        
        // Load module with all necessary relationships
        $module = Module::with([
            'assessments.results.student', // Results through assessments
            'assessments.results.assessment',
            'clos', 
            'assessments', 
            'clos.plos'
        ])
        ->where('id', $module_id)
        ->where('lect_id', $lecturerId)
        ->firstOrFail();

        return Excel::download(new AnalysisExport($module), $module->module_name . '_analysis.xlsx');
    }
}