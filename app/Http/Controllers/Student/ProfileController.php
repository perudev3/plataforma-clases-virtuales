<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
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
            if ($user->photo) {
                $oldPath = public_path('storage/' . $user->photo);
                if (File::exists($oldPath)) {
                    File::delete($oldPath);
                }
            }

            $file = $request->file('photo');
            $name = $file->hashName();
            $destination = public_path('storage/profile');

            if (!File::exists($destination)) {
                File::makeDirectory($destination, 0755, true);
            }

            $file->move($destination, $name);
            $user->photo = 'profile/' . $name;
        }

        $user->save();

        return back()
            ->with('success', 'Perfil actualizado correctamente')
            ->with('tab', $request->hasFile('photo') ? 'foto' : 'datos');
    }
}