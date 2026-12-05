<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\Subject;
use App\Support\LecturerClassCounts;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            ['Students', Student::count(), 'people', route('admin.students.index')],
            ['Lecturers', Lecturer::count(), 'person-workspace', route('admin.lecturers.index')],
            ['Faculties', Faculty::count(), 'building', route('admin.faculties.index')],
            ['Courses', Course::count(), 'mortarboard', route('admin.courses.index')],
        ];

        return view('admin.dashboard', [
            'stats' => $stats,
            'lecturerClasses' => LecturerClassCounts::all(),
            'failedRecordings' => \App\Models\ZoomRecording::where('status', 'failed')
                ->whereHas('meeting')->with('meeting')->orderByDesc('id')->get(),
            'overdueRed' => \App\Support\PaymentOverdue::overdue('red'),
            'overdueYellow' => \App\Support\PaymentOverdue::overdue('yellow'),
            'recentStudents' => Student::with('course')->latest()->take(6)->get(),
            'newSubmissions' => AssignmentSubmission::where('created_at', '>=', now()->subDays(7))->count(),
        ]);
    }
}
