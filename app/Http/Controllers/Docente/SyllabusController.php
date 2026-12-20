<?php

namespace App\Http\Controllers\Docente;

use App\Http\Controllers\Controller;
use App\Course;
use App\Syllabus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SyllabusController extends Controller
{
    private function authorizeCourse(Course $course)
    {
        $user = auth()->user();
        $isAdmin = $user && $user->role === 'admin';
        $isOwner = $user && (int) $course->user_id === (int) $user->id;
        $isAssignedTeacher = $user && $user->role === 'teacher'
            && $course->teachers()->where('users.id', $user->id)->exists();

        abort_unless($isAdmin || $isOwner || $isAssignedTeacher, 403, 'No tienes permiso para gestionar este curso.');
    }

    private function validateLesson(Request $request, $isUpdate = false)
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'duration' => 'nullable|integer|min:0|max:10000',
            'type' => 'required|in:video,pdf,zoom,text',
            'video_url' => 'required_if:type,video|nullable|url|max:255',
            'zoom_link' => 'required_if:type,zoom|nullable|url|max:255',
            'pdf' => ($isUpdate ? 'nullable' : 'required_if:type,pdf|nullable') . '|file|mimes:pdf|max:20480',
            'is_preview' => 'nullable|boolean',
            'order' => 'nullable|integer|min:0|max:10000',
        ]);
    }

    public function index(Course $course)
    {
        $this->authorizeCourse($course);
        $syllabus = $course->syllabus()->orderBy('order')->orderBy('id')->get();
        return view('docente.syllabus.index', compact('course', 'syllabus'));
    }

    public function create(Course $course)
    {
        $this->authorizeCourse($course);
        return view('docente.syllabus.create', compact('course'));
    }

    public function store(Request $request, Course $course)
    {
        $this->authorizeCourse($course);
        $data = $this->validateLesson($request);

        if ($data['type'] !== 'video') {
            $data['video_url'] = null;
        }
        if ($request->hasFile('pdf')) {
            $data['pdf'] = $request->file('pdf')->store('syllabus/pdfs', 'public');
        } else {
            unset($data['pdf']);
        }

        $data['course_id'] = $course->id;
        $data['is_preview'] = ($request->input('is_preview') ? 1 : 0);
        Syllabus::create($data);

        return redirect()->route('syllabus.index', $course)->with('success', 'Tema agregado correctamente.');
    }

    public function edit(Course $course, Syllabus $syllabus)
    {
        $this->authorizeCourse($course);
        abort_unless((int) $syllabus->course_id === (int) $course->id, 404);
        return view('docente.syllabus.edit', compact('course', 'syllabus'));
    }

    public function destroy(Course $course, Syllabus $syllabus)
    {
        $this->authorizeCourse($course);
        abort_unless((int) $syllabus->course_id === (int) $course->id, 404);

        if ($syllabus->pdf) {
            Storage::disk('public')->delete($syllabus->pdf);
        }

        $syllabus->delete();

        return redirect()->route('syllabus.index', $course)->with('success', 'Tema eliminado correctamente.');
    }

    public function update(Request $request, Course $course, Syllabus $syllabus)
    {
        $this->authorizeCourse($course);
        abort_unless((int) $syllabus->course_id === (int) $course->id, 404);

        $data = $this->validateLesson($request, true);
        if ($data['type'] === 'pdf' && !$request->hasFile('pdf') && !$syllabus->pdf) {
            return back()->withErrors(['pdf' => 'Debes adjuntar el archivo PDF.'])->withInput();
        }
        if ($data['type'] !== 'video') {
            $data['video_url'] = null;
        }
        if ($request->hasFile('pdf')) {
            $newPdf = $request->file('pdf')->store('syllabus/pdfs', 'public');
            if ($syllabus->pdf) {
                Storage::disk('public')->delete($syllabus->pdf);
            }
            $data['pdf'] = $newPdf;
        } else {
            unset($data['pdf']);
        }

        $data['is_preview'] = ($request->input('is_preview') ? 1 : 0);
        $syllabus->update($data);

        return redirect()->route('syllabus.index', $course)->with('success', 'Tema actualizado correctamente.');
    }
}