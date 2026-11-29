<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Lecturer;
use App\Models\Module;
use App\Models\Student;
use App\Models\Assessment;
use App\Models\Plo;
use App\Models\Admin;
use App\Models\Semester;
use App\Models\Clo;
use App\Models\Programme;
use App\Imports\StudentsImport;
use Maatwebsite\Excel\Facades\Excel;

class AdminController extends Controller
{
    // Authentication Methods
    public function Index()
    {
        return view('admin.admin_login');
    }

    public function Login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');

        if (Auth::guard('admin')->attempt($credentials)) {
            return redirect()->route('admin.dashboard');
        }

        return back()->withErrors(['email' => 'Invalid credentials']);
    }

    public function Dashboard()
    {
        $stats = [
            'lecturers' => Lecturer::count(),
            'modules' => Module::count(),
            'students' => Student::count(),
            'assessments' => Assessment::count(),
        ];

        return view('admin.index', compact('stats'));
    }

    public function AdminRegister()
    {
        return view('admin.admin_register'); // create this blade file
    }

    public function AdminRegisterCreate(Request $request)
    {
        // validate input
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins',
            'password' => 'required|min:6|confirmed',
        ]);

        // create admin
        Admin::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('login_from')->with('success', 'Admin created successfully!');
    }

    public function AdminLogout()
    {
        Auth::guard('admin')->logout();
        return redirect()->route('login_from');
    }

    // Lecturer CRUD Operations
    public function lecturerIndex(Request $request)
    {
        $query = Lecturer::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $lecturers = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        return view('admin.lecturers.index', compact('lecturers'));
    }

    public function lecturerCreate()
    {
        return view('admin.lecturers.create');
    }

    public function lecturerStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:lecturers,email',
            'password' => 'required|string|min:8',
            'faculty' => 'required|string|max:255',
            'contact' => 'required|string|max:20',
            'status' => 'required|in:0,1'
        ]);

        Lecturer::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'faculty' => $request->faculty,
            'contact' => $request->contact,
            'status' => $request->status,
        ]);

        return redirect()->route('admin.lecturers.index')
            ->with('success', 'Lecturer created successfully');
    }


    public function lecturerEdit($id)
    {
        $lecturer = Lecturer::findOrFail($id);
        return view('admin.lecturers.edit', compact('lecturer'));
    }

    public function lecturerUpdate(Request $request, $id)
    {
        $lecturer = Lecturer::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:lecturers,email,' . $id,
            'faculty' => 'required|string|max:255',
            'contact' => 'required|string|max:20',
            'status' => 'required|in:active,inactive'
        ]);

        $updateData = [
            'name' => $request->name,
            'email' => $request->email,
            'faculty' => $request->faculty,
            'contact' => $request->contact,
            'status' => $request->status === 'active' ? 1 : 0,
        ];

        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($request->password);
        }

        $lecturer->update($updateData);

        return redirect()->route('admin.lecturers.index')
            ->with('success', 'Lecturer updated successfully');
    }

    public function lecturerDestroy($id)
    {
        $lecturer = Lecturer::findOrFail($id);
        $lecturer->delete();

        return redirect()->route('admin.lecturers.index')
            ->with('success', 'Lecturer deleted successfully');
    }

    // Module CRUD Operations
    public function moduleIndex(Request $request)
    {
        $query = Module::with('lecturer');

        // Fetch all lecturers for the filter dropdown
        $lecturers = Lecturer::all();

        // Apply search filter
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('module_name', 'like', '%' . $request->search . '%')
                    ->orWhere('module_code', 'like', '%' . $request->search . '%');
            });
        }

        // Apply semester filter
        if ($request->filled('semester')) {
            $query->where('semester', $request->semester);
        }

        // Apply lecturer filter
        if ($request->filled('lecturer_id')) {
            $query->where('lect_id', $request->lecturer_id);
        }

        // Get paginated results
        $modules = $query->orderBy('created_at', 'desc')->paginate(50)->withQueryString();
        $modules = Module::with(['lecturer', 'semester'])->paginate(50);
        return view('admin.modules.index', compact('modules', 'lecturers'));
    }



    public function moduleCreate()
    {
        $lecturers = Lecturer::where('status', 1)->get();
        $semesters = Semester::all();
        return view('admin.modules.create', compact('lecturers', 'semesters'));
    }

    public function moduleStore(Request $request)
    {
        $request->validate([
            'module_code' => 'required|string',
            'module_name' => 'required|string',
            'lect_id' => 'required|exists:lecturers,id',
            'semester_id' => 'required|exists:semesters,id',
            'num_assessments' => 'nullable|integer|min:1|max:10',
        ]);
        Module::create($request->all());
        Lecturer::all();

        return redirect()->route('admin.modules.index')
            ->with('success', 'Module created successfully');
    }

    public function moduleEdit($id)
    {
        $module = Module::findOrFail($id);
        $lecturers = Lecturer::all();
        $semesters = Semester::all(); // ← Include this
        return view('admin.modules.edit', compact('module', 'lecturers', 'semesters'));
    }

    public function moduleUpdate(Request $request, $id)
    {
        $module = Module::findOrFail($id);

        $request->validate([
            'module_code' => 'required|string',
            'module_name' => 'required|string',
            'lect_id' => 'required|exists:lecturers,id',
            'semester_id' => 'required|exists:semesters,id',
            'num_assessments' => 'nullable|integer|min:1|max:10',
        ]);

        $module->update($request->all());

        return redirect()->route('admin.modules.index')
            ->with('success', 'Module updated successfully');
    }

    public function moduleDestroy($id)
    {
        $module = Module::findOrFail($id);

        // Check if module has associated assessments
        if ($module->assessments()->count() > 0) {
            return back()->with('error', 'Cannot delete module with existing assessments');
        }

        $module->delete();

        return redirect()->route('admin.modules.index')
            ->with('success', 'Module deleted successfully');
    }

    // Assessment CRUD Operations
    public function assessmentIndex(Request $request)
    {
        $query = Assessment::with('module');

        if ($request->filled('search')) {
            $query->whereHas('module', function ($q) use ($request) {
                $q->where('module_name', 'like', '%' . $request->search . '%')
                    ->orWhere('module_code', 'like', '%' . $request->search . '%');
            });
        }
        if ($request->filled('is_final')) {
            $query->where('is_final', $request->is_final);
        }

        if ($request->filled('module')) {
            $query->where('module_id', $request->module);
        }

        $assessments = $query->paginate(50);
        $modules = Module::all();

        return view('admin.assessments.index', compact('assessments', 'modules'));
    }

    public function assessmentCreate()
    {
        $modules = Module::all();
        return view('admin.assessments.create', compact('modules'));
    }

    public function assessmentStore(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|string|max:255',
            'module_id' => 'required|exists:modules,id',
            'weightage' => 'required|numeric|min:0|max:100',
        ]);

        Assessment::create([
            'title' => $request->title,
            'type' => $request->type,
            'module_id' => $request->module_id,
            'weightage' => $request->weightage,
        ]);

        return redirect()->route('admin.assessments.index')->with('success', 'Assessment added successfully.');
    }

    public function assessmentEdit($id)
    {
        $assessment = Assessment::findOrFail($id);
        $modules = Module::all();
        return view('admin.assessments.edit', compact('assessment', 'modules'));
    }


    public function assessmentUpdate(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|string|max:255',
            'module_id' => 'required|exists:modules,id',
            'weightage' => 'required|numeric|min:0|max:100',
        ]);

        $assessment = Assessment::findOrFail($id);
        $assessment->update([
            'title' => $request->title,
            'type' => $request->type,
            'module_id' => $request->module_id,
            'weightage' => $request->weightage,
        ]);

        return redirect()->route('admin.assessments.index')->with('success', 'Assessment updated successfully.');
    }

    public function assessmentDestroy($id)
    {
        $assessment = Assessment::findOrFail($id);
        $assessment->delete();

        return redirect()->route('admin.assessments.index')->with('success', 'Assessment deleted successfully.');
    }


    // Student CRUD Operations
    public function studentIndex(Request $request)
    {
        $search = $request->input('search');
        $programme = $request->input('programme');

        $students = Student::with('semester')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('student_id', 'like', "%$search%")
                        ->orWhere('student_name', 'like', "%$search%");
                });
            })
            ->when($programme, function ($query, $programme) {
                $query->where('programme', $programme);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        // Get distinct programmes from the database
        $programmes = Student::select('programme')->distinct()->pluck('programme');

        return view('admin.students.index', compact('students', 'search', 'programme', 'programmes'));
    }
	//for lectuer
	public function studentLIndex(Request $request)
    {
        $search = $request->input('search');
        $programme = $request->input('programme');

        $students = Student::with('semester')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('student_id', 'like', "%$search%")
                        ->orWhere('student_name', 'like', "%$search%");
                });
            })
            ->when($programme, function ($query, $programme) {
                $query->where('programme', $programme);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(50)->withQueryString();

        // Get distinct programmes from the database
        $programmes = Student::select('programme')->distinct()->pluck('programme');

        return view('students.index', compact('students', 'search', 'programme', 'programmes'));
    }

    public function studentCreate()
    {
        $semesters = Semester::orderBy('name', 'desc')->get();
        $programmes = Programme::all();;
        return view('admin.students.create', compact('semesters', 'programmes'));
    }

    public function studentStore(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|unique:students',
            'student_name' => 'required|string',
            'programme' => 'required|exists:programmes,id',
            'semester_id' => 'required|exists:semesters,id',
        ]);

        // Create with all validated data including semester_id
        Student::create($validated);

        return redirect()->route('admin.students.index')->with('success', 'Student added successfully.');
    }

    public function studentEdit($id)
    {
        $student = Student::findOrFail($id);
        $semesters = Semester::orderBy('name', 'desc')->get();
        $programmes = Programme::all(); // Fetch programmes
        return view('admin.students.edit', compact('student', 'semesters', 'programmes'));
    }

    public function studentUpdate(Request $request, $id)
    {
        $student = Student::findOrFail($id);

        $validated = $request->validate([
            'student_id' => 'required|unique:students,student_id,' . $id,
            'student_name' => 'required|string',
            'programme' => 'required|exists:programmes,id',
            'semester_id' => 'required|exists:semesters,id',
        ]);

        // Update with all validated data including semester_id
        $student->update($validated);

        return redirect()->route('admin.students.index')->with('success', 'Student updated successfully.');
    }

    public function studentDestroy($id)
    {
        $student = Student::findOrFail($id);
        $student->delete();

        return back()->with('success', 'Student deleted successfully.');
    }

    public function studentImport(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv'
        ]);

        try {
            Excel::import(new StudentsImport, $request->file('file'));

            return redirect()->route('admin.students.index')
                ->with('success', 'Students imported successfully.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error importing students: ' . $e->getMessage());
        }
    }

    // PLO CRUD Operations

    public function ploIndex(Request $request)
    {
        $query = Plo::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('plo_code', 'like', '%' . $request->search . '%')
                    ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        $plos = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        return view('admin.plos.index', compact('plos'));
    }


    public function ploCreate()
    {
        return view('admin.plos.create');
    }

    public function ploStore(Request $request)
    {
        $request->validate([
            'plo_code' => 'required|string|unique:plos,plo_code',
            'description' => 'required|string'
        ]);

        Plo::create($request->all());

        return redirect()->route('admin.plos.index')
            ->with('success', 'PLO created successfully');
    }

    public function ploEdit($id)
    {
        $plo = Plo::findOrFail($id);
        return view('admin.plos.edit', compact('plo'));
    }

    public function ploUpdate(Request $request, $id)
    {
        $plo = Plo::findOrFail($id);

        $request->validate([
            'plo_code' => 'required|string|unique:plos,plo_code,' . $id,
            'description' => 'required|string'
        ]);

        $plo->update($request->all());

        return redirect()->route('admin.plos.index')
            ->with('success', 'PLO updated successfully');
    }

    public function ploDestroy($id)
    {
        $plo = Plo::findOrFail($id);

        // Check if PLO is mapped to CLOs
        if ($plo->clos()->count() > 0) {
            return back()->with('error', 'Cannot delete PLO that is mapped to CLOs');
        }

        $plo->delete();

        return redirect()->route('admin.plos.index')
            ->with('success', 'PLO deleted successfully');
    }

    // View all semesters
    public function semesterIndex()
    {
        $semesters = Semester::orderBy('name')->paginate(50);
        return view('admin.semesters.index', compact('semesters'));
    }

    // Create form
    public function semesterCreate()
    {
        return view('admin.semesters.create');
    }

    // Store new semester
    public function semesterStore(Request $request)
    {
        $request->validate([
            'month' => 'required|string',
            'year' => 'required|integer|min:2000|max:2100',
        ]);

        $name = $request->month . ' ' . substr($request->year, -2); // e.g., Jan 23

        Semester::create([
            'name' => $name,
        ]);

        return redirect()->route('admin.semesters.index')->with('success', 'Semester added successfully.');
    }

    // Edit form
    public function semesterEdit($id)
    {
        $semester = Semester::findOrFail($id);
        return view('admin.semesters.edit', compact('semester'));
    }

    // Update semester
    public function update(Request $request, $id)
    {
        $request->validate([
            'month' => 'required|string',
            'year' => 'required|digits:4|integer',
        ]);

        $semester = Semester::findOrFail($id);
        $semester->name = $request->month . '-' . substr($request->year, -2); // e.g., Jan-25
        $semester->save();

        return redirect()->route('admin.semesters.index')->with('success', 'Semester updated successfully.');
    }

    // Delete semester
    public function semesterDestroy($id)
    {
        $semester = Semester::findOrFail($id);
        $semester->delete();

        return redirect()->route('admin.semesters.index')->with('success', 'Semester deleted successfully.');
    }

    // View all CLOs
    public function cloIndex(Request $request)
    {
        $query = Clo::with('module');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('clo_desc', 'like', '%' . $request->search . '%')
                    ->orWhereHas('module', function ($q) use ($request) {
                        $q->where('module_name', 'like', '%' . $request->search . '%')
                            ->orWhere('module_code', 'like', '%' . $request->search . '%');
                    });
            });
        }

        // Change 'module_id' to 'module'
        if ($request->filled('module')) {
            $query->where('module_id', $request->module);
        }

        $clos = $query->orderBy('module_id')->paginate(10);
        $modules = Module::all();

        return view('admin.clos.index', compact('clos', 'modules'));
    }

    // Show create form
    public function cloCreate()
    {
        $modules = Module::all();
        return view('admin.clos.create', compact('modules'));
    }

    // Store CLO
    public function cloStore(Request $request)
    {
        $request->validate([
            'module_id' => 'required|exists:modules,id',
            'clo_number' => 'required|integer|min:1',
            /*'clo_desc' => 'required|string',*/
        ]);

        Clo::create($request->only('module_id', 'clo_number', 'clo_desc'));

        return redirect()->route('admin.clos.index')->with('success', 'CLO created successfully.');
    }

    // Edit form
    public function cloEdit($id)
    {
        $clo = Clo::findOrFail($id);
        $plos = Plo::all();
        $modules = Module::all();
        return view('admin.clos.edit', compact('clo', 'modules', 'plos'));
    }

    // Update CLO
    public function cloUpdate(Request $request, $id)
    {
        $clo = Clo::findOrFail($id);

        $request->validate([
            'module_id' => 'required|exists:modules,id',
            'clo_number' => 'required|integer|min:1',
            /*'clo_desc' => 'required|string',*/
        ]);

        $clo->update($request->only('module_id', 'clo_number', 'clo_desc'));

        return redirect()->route('admin.clos.index')->with('success', 'CLO updated successfully.');
    }

    // Delete CLO
    public function cloDestroy($id)
    {
        $clo = Clo::findOrFail($id);
        $clo->delete();

        return back()->with('success', 'CLO deleted successfully.');
    }

    // Programme CRUD Operations
    public function programmeIndex(Request $request)
    {
        $query = Programme::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $programmes = $query->orderBy('created_at', 'desc')->paginate(50)->withQueryString();

        return view('admin.programmes.index', compact('programmes'));
    }

    public function programmeCreate()
    {
        return view('admin.programmes.create');
    }

    public function programmeStore(Request $request)
    {
        $request->validate([
            'full_name' => 'required|string|unique:programmes,full_name|max:255'
        ]);

        Programme::create([
            'full_name' => $request->full_name,
            'id' => $request->id
        ]);

        return redirect()->route('admin.programmes.index')
            ->with('success', 'Programme created successfully');
    }

    public function programmeEdit($id)
    {
        $programme = Programme::findOrFail($id);
        return view('admin.programmes.edit', compact('programme'));
    }

    public function programmeUpdate(Request $request, $id)
    {
        $programme = Programme::findOrFail($id);

        $request->validate([
            'full_name' => 'required|string|unique:programmes,full_name,' . $id
        ]);

        $programme->update([
            'full_name' => $request->full_name
        ]);

        return redirect()->route('admin.programmes.index')
            ->with('success', 'Programme updated successfully');
    }

    public function programmeDestroy($id)
    {
        $programme = Programme::findOrFail($id);

        // Optional: Check if programme is linked to students
        if ($programme->students()->count() > 0) {
            return back()->with('error', 'Cannot delete programme with linked students');
        }

        $programme->delete();

        return redirect()->route('admin.programmes.index')
            ->with('success', 'Programme deleted successfully');
    }
}
