<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Models\Assignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LecturerAssignmentController extends Controller
{
    public function create(Subject $subject)
    {
        return view('lecturer.assignments.create', compact('subject'));
    }

    public function store(Request $request, Subject $subject)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'due_date' => 'required|date',
            'total_points' => 'required|numeric|min:0',
            'allow_late' => 'nullable|boolean',
            'late_penalty' => 'nullable|numeric|min:0|max:100',
            'submission_type' => 'nullable|string',
            'is_published' => 'nullable|boolean',
            'assignment_file' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,csv,txt,zip,rar,jpg,jpeg,png|max:10240',
        ]);

        $validated['subject_id'] = $subject->id;
        $validated['allow_late'] = true;
        $validated['is_published'] = true;
        $validated['late_penalty'] = $validated['late_penalty'] ?? 0;

        if ($request->hasFile('assignment_file')) {
            $validated['file_path'] = \App\Support\UploadNames::store($request->file('assignment_file'), 'assignments');
        }

        unset($validated['assignment_file']);

        Assignment::create($validated);

        return redirect()
            ->route('lecturer.subject.assignments', $subject->id)
            ->with('success', 'Assignment created successfully');
    }

    public function edit(Subject $subject, Assignment $assignment)
    {
        return view('lecturer.assignments.edit', compact('subject', 'assignment'));
    }

    public function update(Request $request, Subject $subject, Assignment $assignment)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'due_date' => 'required|date',
            'total_points' => 'required|numeric|min:0',
            'allow_late' => 'nullable|boolean',
            'late_penalty' => 'nullable|numeric|min:0|max:100',
            'submission_type' => 'nullable|string',
            'is_published' => 'nullable|boolean',
            'assignment_file' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,csv,txt,zip,rar,jpg,jpeg,png|max:10240',
        ]);

        $validated['allow_late'] = true;
        $validated['is_published'] = true;
        $validated['late_penalty'] = $validated['late_penalty'] ?? 0;

        if ($request->hasFile('assignment_file')) {
            $validated['file_path'] = \App\Support\UploadNames::store($request->file('assignment_file'), 'assignments');
        } else {
            unset($validated['file_path']);
        }

        unset($validated['assignment_file']);

        $assignment->update($validated);

        return $this->returnTo(route('lecturer.subject.assignments', $subject->id))
            ->with('success', 'Assignment updated successfully');
    }

    public function destroy(Subject $subject, Assignment $assignment)
    {
        // Optional safety check: make sure this assignment belongs to this subject
        abort_if($assignment->subject_id !== $subject->id, 404);

        if ($assignment->file_path) {
            Storage::disk('public')->delete($assignment->file_path);
        }

        $assignment->delete();

        return $this->returnTo(route('lecturer.subject.assignments', $subject->id))
            ->with('success', 'Assignment deleted successfully');
    }
}