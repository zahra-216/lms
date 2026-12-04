<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Session;
use App\Models\Course;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Assignment;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function dashboard()
    {
        if (!Session::has('student_id')) {
            return redirect()->route('login');
        }

        $studentId = Session::get('student_id');

        $student = Student::with(['course', 'level'])->find($studentId);

        if (!$student) {
            return redirect()->route('login');
        }

        $course = $student->course;
        $level  = $student->level;

        $currentSemester = Semester::find($student->semester_id);
        $currentNumber = $currentSemester
            ? (int) filter_var($currentSemester->name, FILTER_SANITIZE_NUMBER_INT)
            : null;

        $semesters = Semester::where('course_id', $student->course_id)
            ->where('level_id', $student->level_id)
            ->get()
            ->filter(function ($sem) use ($currentNumber) {
                if (!$currentNumber) return true;
                $num = (int) filter_var($sem->name, FILTER_SANITIZE_NUMBER_INT);
                return $num <= $currentNumber;
            })
            ->values();

        $pendingAssignments = Assignment::with('subject')
            ->where('is_published', true)
            ->whereHas('subject', function ($q) use ($student) {
                $q->where('course_id', $student->course_id)
                ->where('level_id', $student->level_id)
                ->where('semester_id', $student->semester_id);
            })
            ->whereDoesntHave('submissions', function ($q) use ($studentId) {
                $q->where('student_id', $studentId);
            })
            ->orderBy('due_date')
            ->get();

        // the timetable of the student's own course, level and current semester
        $timetable = \App\Models\Timetable::with(['course', 'level', 'semester', 'rows.subject', 'rows.lecturer'])
            ->where('course_id', $student->course_id)
            ->where('level_id', $student->level_id)
            ->where('semester_id', $student->semester_id)
            ->first();

        // payment overdue warning (null when there is no payment plan or nothing left to pay)
        $overdue = \App\Support\PaymentOverdue::info($student);

        return view('dashboard', compact(
            'student',
            'course',
            'level',
            'semesters',
            'pendingAssignments',
            'timetable',
            'overdue'
        ));
    }

}