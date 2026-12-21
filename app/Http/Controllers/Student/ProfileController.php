<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function index()
    {
        return view('student.profile');
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'dni' => ['required', 'digits:8', Rule::unique('users', 'dni')->ignore($user->id)],
            'whatsapp' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]{8,20}$/'],
            'photo' => 'nullable|image|max:5120',
        ]);

        $user->email = $data['email'];
        $user->dni = $data['dni'];
        $user->whatsapp = $data['whatsapp'];

        if ($request->hasFile('photo')) {
            if ($user->photo && !filter_var($user->photo, FILTER_VALIDATE_URL)) {
                Storage::disk('public')->delete($user->photo);
            }

            $user->photo = $request->file('photo')->store('profile', 'public');
        }

        $user->save();

        return back()
            ->with('success', 'Perfil actualizado correctamente')
            ->with('tab', $request->hasFile('photo') ? 'foto' : 'datos');
    }
}