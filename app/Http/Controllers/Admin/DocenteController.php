<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use App\User;

class DocenteController extends Controller
{
    public function index()
    {
        $docentes = User::where('role', 'teacher')->orderBy('name')->get();
        return view('admin.docentes.index', compact('docentes'));
    }

    public function create()
    {
        return view('admin.docentes.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'whatsapp' => 'required|string|max:20',
            'photo' => 'nullable|image|max:5120',
            'academic_level' => 'nullable|string|max:5000',
        ]);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('docentes', 'public');
        }

        $data['role'] = 'teacher';
        User::create($data);

        return redirect()->route('docentes.index')->with('success', 'Docente creado correctamente.');
    }

    public function edit(User $docente)
    {
        abort_unless($docente->role === 'teacher', 404);
        return view('admin.docentes.edit', compact('docente'));
    }

    public function update(Request $request, User $docente)
    {
        abort_unless($docente->role === 'teacher', 404);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($docente->id)],
            'whatsapp' => 'required|string|max:20',
            'photo' => 'nullable|image|max:5120',
            'academic_level' => 'nullable|string|max:5000',
        ]);

        if ($request->hasFile('photo')) {
            $newPhoto = $request->file('photo')->store('docentes', 'public');
            if ($docente->photo) {
                Storage::disk('public')->delete($docente->photo);
            }
            $data['photo'] = $newPhoto;
        }

        $docente->update($data);
        return redirect()->route('docentes.index')->with('success', 'Docente actualizado correctamente.');
    }

    public function destroy(User $docente)
    {
        abort_unless($docente->role === 'teacher', 404);

        if ($docente->photo) {
            Storage::disk('public')->delete($docente->photo);
        }

        $docente->teachingCourses()->detach();
        $docente->delete();

        return redirect()->route('docentes.index')->with('success', 'Docente eliminado correctamente.');
    }
}