<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LecturerNoteController extends Controller
{
    public function create(Subject $subject)
    {
        return view('lecturer.notes.create', compact('subject'));
    }

    public function store(Request $request, Subject $subject)
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'description' => 'nullable|string',
            'type' => 'required|in:document,video,link,text,image',
            'file_path' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,csv,txt,zip,rar,jpg,jpeg,png,mp3,mp4|max:51200',
            'url' => 'nullable|string',
        ]);

        if ($request->hasFile('file_path')) {
            $validated['file_path'] = \App\Support\UploadNames::store($request->file('file_path'), 'notes');
        }

        $validated['subject_id'] = $subject->id;

        Note::create($validated);

        return redirect()
            ->route('lecturer.subject.notes', $subject->id)
            ->with('success', 'Note added successfully');
    }

    public function edit(Subject $subject, Note $note)
    {
        return view('lecturer.notes.edit', compact('subject', 'note'));
    }

    public function update(Request $request, Subject $subject, Note $note)
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'description' => 'nullable|string',
            'type' => 'required|in:document,video,link,text,image',
            'file_path' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,csv,txt,zip,rar,jpg,jpeg,png,mp3,mp4|max:51200',
            'url' => 'nullable|string',
            'order' => 'nullable|integer',
            'is_published' => 'required|boolean',
        ]);

        if ($request->hasFile('file_path')) {
            if ($note->file_path) {
                Storage::disk('public')->delete($note->file_path);
            }
            $validated['file_path'] = \App\Support\UploadNames::store($request->file('file_path'), 'notes');
        } else {
            $validated['file_path'] = $note->file_path;
        }

        $note->update($validated);

        return $this->returnTo(route('lecturer.subject.notes', $subject->id))
            ->with('success', 'Note updated successfully');
    }

    public function destroy(Subject $subject, Note $note)
    {
        if ($note->file_path) {
            Storage::disk('public')->delete($note->file_path);
        }

        $note->delete();

        return back()->with('success', 'Note deleted successfully');
    }

    public function download(Note $note)
    {
        abort_unless($note->file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($note->file_path), 404,
            'This file is no longer available. Please tell your lecturer or the campus office.');

        return Storage::disk('public')->download($note->file_path, \App\Support\UploadNames::downloadName($note->file_path, $note->title));
    }
}