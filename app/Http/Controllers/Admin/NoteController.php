<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Subject;
use App\Models\Note;
use Illuminate\Support\Facades\Storage;

class NoteController extends Controller
{
    public function index(Subject $subject)
    {
        $notes = $subject->notes()->orderBy('order')->paginate(10);
        return view('admin.notes.index', compact('subject','notes'));
    }

    public function create(Subject $subject)
    {
        return view('admin.notes.create', compact('subject'));
    }

    public function store(Request $request, Subject $subject)
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'description' => 'nullable|string',
            'type' => 'required|in:document,video,link,text,image',
            'file_path' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,csv,txt,zip,rar,jpg,jpeg,png,mp3,mp4|max:51200',
            'url' => 'nullable|string',
            'order' => 'nullable|integer',
            'is_published' => 'nullable|boolean'
        ]);

        if($request->hasFile('file_path')){
            $validated['file_path'] = \App\Support\UploadNames::store($request->file('file_path'), 'notes');
        }

        $validated['subject_id'] = $subject->id;

        Note::create($validated);

        return $this->returnTo(route('admin.subjects.notes.index',$subject->id))
            ->with('success','Note Added Successfully');
    }

    public function edit(Subject $subject, Note $note)
    {
        return view('admin.notes.edit', compact('subject','note'));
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
            'is_published' => 'required|boolean'
        ]);

        if ($request->hasFile('file_path')) {

            if ($note->file_path) {
                Storage::disk('public')->delete($note->file_path);
            }

            $validated['file_path'] =
                \App\Support\UploadNames::store($request->file('file_path'), 'notes');
        } else {
            $validated['file_path'] = $note->file_path;
        }

        $note->update($validated);

        return $this->returnTo(route('admin.subjects.notes.index',$subject->id))
            ->with('success','Note Updated Successfully');
    }

    public function destroy(Subject $subject, Note $note)
    {
        if($note->file_path){
            Storage::disk('public')->delete($note->file_path);
        }

        $note->delete();

        return back()->with('success','Note Deleted Successfully');
    }

    public function download(Subject $subject, Note $note)
    {
        abort_unless($note->file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($note->file_path), 404,
            'This file is no longer available. Please tell your lecturer or the campus office.');

        return Storage::disk('public')
            ->download($note->file_path, \App\Support\UploadNames::downloadName($note->file_path, $note->title));
    }
}