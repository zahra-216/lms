<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lecturer;
use App\Models\LecturerPayment;
use App\Models\Course;
use App\Support\LecturerClassCounts;
use Illuminate\Http\Request;

class LecturerPaymentController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $lecturers = Lecturer::when($search, function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('username', 'like', "%{$search}%");
        })->get();

        return view('admin.lecturer-payments.index', compact('lecturers', 'search'));
    }

    public function show(Request $request, $lecturerId)
    {
        $lecturer = Lecturer::findOrFail($lecturerId);
        $courses = Course::all();
        $payments = LecturerPayment::with('courses')
            ->where('lecturer_id', $lecturerId)
            ->latest('date')
            ->get();

        // Opened from the dashboard's Online / Physical figure: pre-fill the type and the hours since the last payment.
        $prefill = null;
        $type = $request->query('type');
        if (array_key_exists((string) $type, LecturerClassCounts::TYPES)) {
            $prefill = ['type' => $type] + LecturerClassCounts::forLecturer($lecturer)['types'][$type];
        }

        return view('admin.lecturer-payments.show', compact('lecturer', 'courses', 'payments', 'prefill'));
    }

    public function store(Request $request, $lecturerId)
    {
        $request->validate([
            'course_ids' => 'required|array',
            'course_ids.*' => 'exists:courses,id',
            'type_of_lecture' => 'required|in:online,physical',
            'date' => 'required|date',
            'total_hours' => 'nullable|numeric|min:0',
            'payment_type' => 'required|in:per_month,per_hour,per_day',
            'rate_amount' => 'required|numeric|min:0',
            'total_payment' => 'required|numeric|min:0',
            'completed_payment' => 'nullable|numeric|min:0',
            'paid_date' => 'required|date',
            'invoice_no' => 'nullable|string|max:255',
            'remarks' => 'nullable|string',
        ]);

        // an empty "Completed Payment" box means nothing paid yet (the column does not accept empty)
        $payment = LecturerPayment::create(
            ['completed_payment' => $request->input('completed_payment') ?? 0, 'lecturer_id' => $lecturerId]
            + $request->except('course_ids')
        );
        $payment->courses()->sync($request->course_ids);

        return back()->with('success', 'Payment record added!');
    }

    public function edit($id)
    {
        $payment = LecturerPayment::with('courses')->findOrFail($id);
        $courses = Course::all();
        $selectedCourseIds = $payment->courses->pluck('id')->toArray();

        return view('admin.lecturer-payments.edit', compact('payment', 'courses', 'selectedCourseIds'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'course_ids' => 'required|array',
            'course_ids.*' => 'exists:courses,id',
            'type_of_lecture' => 'required|in:online,physical',
            'date' => 'required|date',
            'total_hours' => 'nullable|numeric|min:0',
            'payment_type' => 'required|in:per_month,per_hour,per_day',
            'rate_amount' => 'required|numeric|min:0',
            'total_payment' => 'required|numeric|min:0',
            'completed_payment' => 'nullable|numeric|min:0',
            'paid_date' => 'required|date',
            'invoice_no' => 'nullable|string|max:255',
            'remarks' => 'nullable|string',
        ]);

        $payment = LecturerPayment::findOrFail($id);
        $payment->update(['completed_payment' => $request->input('completed_payment') ?? 0] + $request->except('course_ids'));
        $payment->courses()->sync($request->course_ids);

        return $this->returnTo(route('admin.lecturer-payments.show', $payment->lecturer_id))
            ->with('success', 'Payment updated!');
    }

    public function destroy($id)
    {
        $payment = LecturerPayment::findOrFail($id);
        $lecturerId = $payment->lecturer_id;
        $payment->delete();

        return $this->returnTo(route('admin.lecturer-payments.show', $lecturerId))
            ->with('success', 'Payment deleted!');
    }
}