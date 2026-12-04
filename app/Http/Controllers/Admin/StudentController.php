<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Student;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\Mark;
use App\Models\Course;
use App\Models\Level;
use App\Models\Semester;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $students = Student::with(['course.faculty', 'level'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('registration_no', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->get();

        $levelOrder = ['Diploma', 'HND', 'Top-up', 'Degree'];

        $grouped = [];

        foreach ($levelOrder as $levelName) {
            $levelStudents = $students->filter(function ($student) use ($levelName) {
                return $student->level && $student->level->name === $levelName;
            });

            $grouped[$levelName] = $levelStudents
                ->groupBy(function ($student) {
                    return optional(optional($student->course)->faculty)->name ?? 'Unassigned Faculty';
                })
                ->map(function ($facultyStudents) {
                    return $facultyStudents->groupBy(function ($student) {
                        return optional($student->course)->name ?? 'Unassigned Course';
                    });
                });
        }

        return view('admin.students.index', [
            'grouped' => $grouped,
            'search' => $search,
            'allSemesters' => Semester::all(),
        ]);
    }

    public function create()
    {
        $courses = Course::active()->orderBy('name')->get();
        return view('admin.students.create', compact('courses'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'registration_no' => strtoupper($request->registration_no),
        ]);
        $request->validate([
            'registration_no' => [
                'required',
                'unique:students,registration_no',
            ],
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'branch' => 'required|string|max:255',
            'course_id' => 'required|integer',
            'level_id' => 'required|integer',
            'semester_id' => 'required|integer',
            'password' => 'required|string|min:15',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);
        $data = [
            'registration_no' => $request->registration_no,
            'name' => $request->name,
            'email' => $request->email,
            'branch' => $request->branch,
            'course_id' => $request->course_id,
            'level_id' => $request->level_id,
            'semester_id' => $request->semester_id,
            'password' => Hash::make($request->password),

        ];

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('students', 'public');
        }

        Student::create($data);

        return $this->returnTo(route('admin.students.index'))
            ->with('success', 'Student added successfully!');
    }

    public function edit($id)
    {
        $student = Student::findOrFail($id);
        // offered courses, plus the student's own course if it is not offered any more
        $courses = Course::active()->orWhere('id', $student->course_id)->orderBy('name')->get();
        $levels = Level::where('course_id', $student->course_id)
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $student->level_id))->get();
        $semesters = Semester::where('level_id', $student->level_id)->get();
        $overdue = \App\Support\PaymentOverdue::info($student);
        return view('admin.students.edit', compact('student', 'courses', 'levels', 'semesters', 'overdue'));
    }

    public function update(Request $request, $id)
    {
        $student = Student::findOrFail($id);

        $request->merge([
            'registration_no' => strtoupper($request->registration_no),
        ]);

        $request->validate([
            'registration_no' => [
                'required',
                'unique:students,registration_no,' . $student->id,
            ],
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'branch' => 'required|string|max:255',
            'course_id' => 'required|integer',
            'level_id' => 'required|integer',
            'semester_id' => 'required|integer',
            'password' => 'nullable|string|min:6|confirmed',
            'status' => 'required|in:active,inactive,dropped',
            'access_until' => 'nullable|date',
        ]);

        // A status chosen by the admin is never switched back automatically by the payment overdue check
        if ($student->status !== $request->status) {
            $student->status_reason = null;
        }
        $student->access_until = $request->access_until ?: null;

        $student->registration_no = $request->registration_no;
        $student->name = $request->name;
        $student->email = $request->email;
        $student->branch = $request->branch;
        $student->course_id = $request->course_id;
        $student->level_id = $request->level_id;
        $student->semester_id = $request->semester_id;
        $student->status = $request->status;

        if ($request->filled('password')) {
            $student->password = Hash::make($request->password);
        }

        $student->save();

        return $this->returnTo(route('admin.students.index'))
            ->with('success', 'Student updated successfully!');
    }

    public function destroy($id)
    {
        Student::findOrFail($id)->delete();

        return $this->returnTo(route('admin.students.index'))
            ->with('success', 'Student deleted!');
    }

    public function bulkUpdateSemester(Request $request)
    {
        $request->validate([
            'student_ids' => 'required|array',
            'student_ids.*' => 'exists:students,id',
            'semester_id' => 'required|exists:semesters,id',
        ]);

        Student::whereIn('id', $request->student_ids)->update(['semester_id' => $request->semester_id]);

        return back()->with('success', 'Semester updated for selected students!');
    }

    public function notes($id)
    {
        $subject = Subject::findOrFail($id);
        $notes = Note::where('subject_id', $id)->get();
        return view('student.notes', compact('subject', 'notes'));
    }

    public function profile()
    {
        $student = auth()->guard('student')->user();

        if (!$student) {
            return redirect()->route('login');
        }

        return view('student.profile', compact('student'));
    }

    public function updatePhoto(Request $request)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png|max:2048'
        ]);

        $studentId = session('student_id');

        if (!$studentId) {
            return redirect()->route('login');
        }

        $student = Student::find($studentId);

        if (!$student) {
            return redirect()->route('login');
        }

        if ($student->photo && Storage::disk('public')->exists($student->photo)) {
            Storage::disk('public')->delete($student->photo);
        }

        $path = $request->file('photo')->store('students', 'public');

        $student->update([
            'photo' => $path
        ]);

        return back()->with('success', 'Profile photo updated successfully!');
    }

    public function showQr($id)
    {
        $student = Student::findOrFail($id);
        $token = $student->ensureQrToken();

        $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::size(300)->generate($token);

        return response($svg)->header('Content-Type', 'image/svg+xml');
    }
}