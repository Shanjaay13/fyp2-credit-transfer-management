<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Module;
use App\Models\Plo;
use App\Models\Clo;
use App\Models\Assessment;
use App\Models\CloPlo;
use App\Models\AssessmentClo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MappingController extends Controller
{
    public function create($module_id)
    {
        try {
            $module = Module::findOrFail($module_id);

            if ($module->lect_id != Auth::guard('lecturer')->id()) {
                abort(403, 'Unauthorized action.');
            }

            $clos = Clo::where('module_id', $module_id)->get();

            // If no CLOs exist, create default ones
            if ($clos->isEmpty()) {
                for ($i = 1; $i <= 3; $i++) {
                    Clo::create([
                        'module_id' => $module_id,
                        'clo_number' => $i,
                        // 'clo_desc' => "Course Learning Outcome {$i} - Please edit this description"
                    ]);
                }
                $clos = Clo::where('module_id', $module_id)->get();
            }

            return view('mapping.create', [
                'module' => $module,
                'assessments' => $module->assessments()->with('clos')->get(),
                'plos' => Plo::all(),
                'clos' => $clos->sortBy('clo_number'),
                'initialCloCount' => $clos->count()
            ]);
        } catch (\Exception $e) {
            Log::error('Mapping create error', [
                'error' => $e->getMessage(),
                'module_id' => $module_id,
                'trace' => $e->getTraceAsString()
            ]);
            return back()->with('error', 'Failed to load mapping page');
        }
    }

    public function store(Request $request, $module_id)
    {
        $validated = $request->validate([
            'assessment_clo' => 'nullable|array',
            'clo_plo' => 'nullable|array',
            'clo_ids' => 'nullable|array',
        ]);

        DB::beginTransaction();

        try {
            $module = Module::findOrFail($module_id);

            // Collect existing IDs for safe deletes / checks
            $existingCloIds = Clo::where('module_id', $module_id)->pluck('id')->toArray();
            $existingAssessmentIds = Assessment::where('module_id', $module_id)->pluck('id')->toArray();

            // Clear existing mappings for this module (safe: uses explicit IDs)
            if (!empty($existingCloIds)) {
                CloPlo::whereIn('clo_id', $existingCloIds)->delete();
            }
            if (!empty($existingAssessmentIds)) {
                AssessmentClo::whereIn('assessment_id', $existingAssessmentIds)->delete();
            }

            // 1) Process CLOs (map by input index to avoid collisions)
            $inputCloValues = $request->input('clo_ids', []);
            $clo_mapping = [];     // maps input index/token => real DB clo_id
            $clo_number = 1;

            foreach ($inputCloValues as $inputIndex => $formValue) {
                // If form gave a numeric id and it exists for this module, update it
                if (is_numeric($formValue) && (int)$formValue > 0) {
                    $clo = Clo::where('id', (int)$formValue)
                        ->where('module_id', $module_id)
                        ->first();

                    if ($clo) {
                        $clo->update(['clo_number' => $clo_number]);
                    } else {
                        // numeric id supplied but not found in this module -> create new
                        $clo = Clo::create([
                            'module_id' => $module_id,
                            'clo_number' => $clo_number,
                        ]);
                    }
                } else {
                    // new/blank token -> create
                    $clo = Clo::create([
                        'module_id' => $module_id,
                        'clo_number' => $clo_number,
                    ]);
                }

                // IMPORTANT: map using the input index (position) — guaranteed unique per row
                $clo_mapping[$inputIndex] = $clo->id;
                $clo_number++;
            }

            // OPTIONAL: delete old CLO rows that were removed in the form.
            // If you want to keep old CLO rows, remove this block.
            $keptCloIds = array_values($clo_mapping);
            if (!empty($keptCloIds)) {
                Clo::where('module_id', $module_id)
                    ->whereNotIn('id', $keptCloIds)
                    ->delete();
            } else {
                // If no CLOs submitted, remove all clo rows for module (if desired)
                Clo::where('module_id', $module_id)->delete();
            }

            // helper to resolve a "form reference" (could be index, numeric DB id, or token)
            $resolveCloId = function ($formRef) use ($inputCloValues, $clo_mapping, $module_id) {
                // direct mapping by input index/token
                if (isset($clo_mapping[$formRef])) {
                    return $clo_mapping[$formRef];
                }

                // numeric DB id passed directly
                if (is_numeric($formRef) && (int)$formRef > 0) {
                    $num = (int)$formRef;
                    $c = Clo::where('id', $num)->where('module_id', $module_id)->first();
                    if ($c) return $c->id;
                }

                // maybe the formRef is the value stored in inputCloValues, find its position
                $pos = array_search($formRef, $inputCloValues, true);
                if ($pos !== false && isset($clo_mapping[$pos])) {
                    return $clo_mapping[$pos];
                }

                // couldn't resolve
                return null;
            };

            // 2) Process Assessment → CLO mappings (defensive: ensure assessment belongs to module)
            foreach ($request->input('assessment_clo', []) as $assessment_id => $clo_data) {
                if (!in_array((int)$assessment_id, $existingAssessmentIds)) {
                    // skip unknown assessment ids (defensive)
                    continue;
                }

                $clo_refs = is_string($clo_data) ? json_decode($clo_data, true) : $clo_data;
                if (!is_array($clo_refs)) {
                    continue;
                }

                foreach ($clo_refs as $formRef) {
                    $dbCloId = $resolveCloId($formRef);
                    if ($dbCloId) {
                        AssessmentClo::firstOrCreate([
                            'assessment_id' => $assessment_id,
                            'clo_id' => $dbCloId,
                        ]);
                    }
                }
            }

            // 3) Process CLO → PLO mappings
            foreach ($request->input('clo_plo', []) as $plo_id => $clo_data) {
                $clo_refs = is_string($clo_data) ? json_decode($clo_data, true) : $clo_data;
                if (!is_array($clo_refs)) continue;

                foreach ($clo_refs as $formRef) {
                    $dbCloId = $resolveCloId($formRef);
                    if ($dbCloId) {
                        CloPlo::firstOrCreate([
                            'clo_id' => $dbCloId,
                            'plo_id' => $plo_id,
                        ]);
                    }
                }
            }

            DB::commit();

            return redirect()->route('modules.index')->with('success', 'Mapping saved successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Mapping save failed', [
                'error' => $e->getMessage(),
                'module_id' => $module_id,
                'request' => $request->all(),
                'trace' => $e->getTraceAsString()
            ]);

            return back()->withInput()->with('error', 'Error saving mapping: ' . $e->getMessage());
        }
    }
}
