<?php

namespace App\Http\Middleware;

use App\Models\Student;
use App\Support\PaymentOverdue;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Students who are not active (set to Inactive or Dropped Out by the admin) cannot open
 * anything that belongs to a module: module pages, notes, videos, recordings, assignments, quizzes, marks and
 * file downloads. Checked on the server, so typing the address or calling it from a script is blocked too.
 *
 * Everything else stays open (dashboard, payments, profile, notifications, chat) - see OPEN.
 */
class EnsureStudentIsActive
{
    /** Student pages that stay open for students who are not active (route names, or the URI for unnamed ones). */
    private const OPEN = [
        'student.my.payments',
        'student.profile', 'student.profile.edit', 'student.profile.update', 'student.photo.update',
        'student.notification.read', 'student.notification.readAll',
        'student.chat.index', 'student.chat.show', 'student.chat.store', 'student.chat.poll',
        'student/semester/{id}/subjects', // the module list on the dashboard stays visible; opening a module is blocked
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $student = Student::find(session('student_id'));
        $route = $request->route();

        if (! $student || $student->status === 'active' || ! $route
            || in_array($route->getName(), self::OPEN, true) || in_array($route->uri(), self::OPEN, true)) {
            return $next($request);
        }

        // payment message when the student also has an overdue payment (more than 1 month)
        $overdue = PaymentOverdue::info($student);
        $overdue = $overdue && $overdue['level'] !== 'ok' ? $overdue : null;
        $message = $overdue
            ? 'Your payment is overdue, so access to course materials is blocked. Please contact the campus admin office.'
            : 'Access to course materials is blocked for your account. Please contact the campus admin office.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => $message, 'blocked' => true], 403);
        }

        return response()->view('student.access-blocked', compact('student', 'overdue', 'message'), 403);
    }
}
