<?php

namespace App\Http\Controllers\Docente;

use App\Http\Controllers\Controller;
use App\Course;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class CourseController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $courses = Course::where('user_id', Auth::id())
            ->orWhereHas('teachers', function ($query) use ($user) {
                $query->where('users.id', $user->id);
            })
            ->latest()->get();
        return view('docente.courses.index', compact('courses'));
    }

    public function create()
    {
        $docentes = User::where('role', 'teacher')->orderBy('name')->get();
        return view('docente.courses.create', compact('docentes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:160',
            'description' => 'required|string',
            'directed_to' => 'nullable|string|max:5000',
            'programa' => 'required|in:curso,diplomado,especializacion,seminario',
            'is_paid' => 'nullable|boolean',
            'price' => 'required_if:is_paid,1|nullable|numeric|min:0',
            'discount_price' => 'required_if:price_display,discount|nullable|numeric|min:0|lte:price',
            'price_display' => 'nullable|in:regular,discount',
            'start_date' => 'nullable|date',
            'duration_weeks' => 'nullable|integer|min:0|max:520',
            'hours' => 'nullable|integer|min:0|max:10000',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'class_days' => 'nullable|string|max:255',
            'currency' => 'nullable|in:PEN,USD',
            'modality' => 'nullable|string|max:100',
            'has_certificate' => 'nullable|boolean',
            'certificate_type' => 'nullable|string|max:100',
            'is_featured' => 'nullable|boolean',
            'image' => 'nullable|image|max:5120',
            'banner' => 'nullable|image|max:8192',
            'promo_video' => 'nullable|url|max:2000',
            'teacher_ids' => 'nullable|array',
            'teacher_ids.*' => ['integer', Rule::exists('users', 'id')->where(function ($query) {
                $query->where('role', 'teacher');
            })],
        ]);

        // IMAGE
        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $name = $file->hashName();
            $destination = public_path('storage/courses');
            if (!File::exists($destination)) File::makeDirectory($destination, 0755, true);
            $file->move($destination, $name);
            $imagePath = 'courses/'.$name;
        }

        // BANNER
        $bannerPath = null;
        if ($request->hasFile('banner')) {
            $file = $request->file('banner');
            $name = $file->hashName();
            $destination = public_path('storage/courses/banners');
            if (!File::exists($destination)) File::makeDirectory($destination, 0755, true);
            $file->move($destination, $name);
            $bannerPath = 'courses/banners/'.$name;
        }

        // CREATE COURSE
        $baseSlug = Str::slug($data['title']);
        $slug = $baseSlug ?: 'curso';
        $suffix = 1;
        while (Course::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $suffix++;
        }

        $course = Course::create([
            'slug'             => $slug,
            'title'            => $data['title'],
            'subtitle'         => $request->subtitle,           // ★ NUEVO
            'description'      => $data['description'],
            'directed_to'      => $request->directed_to,
            'programa'         => $data['programa'],
            'start_time'       => $request->start_time,
            'class_days'       => $request->class_days,
            'start_date'       => $request->start_date,
            'duration_weeks'   => $request->duration_weeks,
            'hours'            => $request->hours,
            'modality'         => $request->modality,
            'has_certificate'  => $request->has_certificate,
            'certificate_type' => $request->certificate_type,
            'discount_price'   => $request->is_paid ? $request->discount_price : null,
            'end_time'         => $request->end_time,
            'is_paid'          => $request->is_paid,
            'price'            => $request->is_paid ? $request->price : null,
            'currency'         => $request->currency ?: 'PEN',
            'price_display'    => $request->is_paid ? ($request->price_display ?? 'regular') : 'regular', // ★ NUEVO
            'promo_video'      => $request->promo_video,
            'image'            => $imagePath,
            'banner'           => $bannerPath,
            'user_id'          => Auth::id(),
            'status'           => 1,
            'is_featured'      => $request->is_featured,
        ]);

        // SYNC DOCENTES
        if ($request->filled('teacher_ids')) {
            $syncData = [];
            foreach ($request->teacher_ids as $teacherId) {
                $role = $request->input('teacher_role_'.$teacherId, 'colaborador');
                if (!in_array($role, ['principal', 'colaborador', 'invitado'], true)) {
                    $role = 'colaborador';
                }
                $syncData[$teacherId] = ['role' => $role];
            }
            $course->teachers()->sync($syncData);
        }

        return redirect()
            ->route('courses.index')
            ->with('success', 'Curso creado correctamente ✅');
    }

    public function edit($id)
    {
        $course   = Course::with('teachers')->findOrFail($id);
        $docentes = User::where('role', 'teacher')->orderBy('name')->get();
        return view('docente.courses.edit', compact('course', 'docentes'));
    }

    public function destroy($id)
    {
        $course = Course::findOrFail($id);

        foreach ($course->syllabus as $lesson) {
            if ($lesson->pdf) {
                Storage::disk('public')->delete($lesson->pdf);
            }
        }

        if ($course->image) {
            File::delete(public_path('storage/' . $course->image));
        }
        if ($course->banner) {
            File::delete(public_path('storage/' . $course->banner));
        }

        $course->teachers()->detach();
        $course->students()->detach();
        $course->delete();

        return redirect()->route('courses.index')->with('success', 'Curso eliminado correctamente.');
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:160',
            'description' => 'required|string',
            'directed_to' => 'nullable|string|max:5000',
            'programa' => 'required|in:curso,diplomado,especializacion,seminario',
            'is_paid' => 'nullable|boolean',
            'price' => 'required_if:is_paid,1|nullable|numeric|min:0',
            'discount_price' => 'required_if:price_display,discount|nullable|numeric|min:0|lte:price',
            'price_display' => 'nullable|in:regular,discount',
            'start_date' => 'nullable|date',
            'duration_weeks' => 'nullable|integer|min:0|max:520',
            'hours' => 'nullable|integer|min:0|max:10000',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'class_days' => 'nullable|string|max:255',
            'currency' => 'nullable|in:PEN,USD',
            'modality' => 'nullable|string|max:100',
            'has_certificate' => 'nullable|boolean',
            'certificate_type' => 'nullable|string|max:100',
            'is_featured' => 'nullable|boolean',
            'image' => 'nullable|image|max:5120',
            'banner' => 'nullable|image|max:8192',
            'promo_video' => 'nullable|url|max:2000',
            'teacher_ids' => 'nullable|array',
            'teacher_ids.*' => ['integer', Rule::exists('users', 'id')->where(function ($query) {
                $query->where('role', 'teacher');
            })],
        ]);

        $course = Course::findOrFail($id);

        $course->title            = $request->title;
        $course->subtitle         = $request->subtitle;         // ★ NUEVO
        $course->programa         = $request->programa;
        $course->description      = $request->description;
        $course->directed_to      = $request->directed_to;
        $course->start_time       = $request->start_time;
        $course->end_time         = $request->end_time;
        $course->duration_weeks   = $request->duration_weeks;
        $course->hours            = $request->hours;
        $course->class_days       = $request->class_days;
        $course->modality         = $request->modality;
        $course->is_paid          = $request->is_paid;
        $course->price            = $request->is_paid ? $request->price : null;
        $course->discount_price   = $request->is_paid ? $request->discount_price : null;
        $course->currency         = $request->currency ?: 'PEN';
        $course->price_display    = $request->is_paid ? ($request->price_display ?? 'regular') : 'regular'; // ★ NUEVO
        $course->has_certificate  = $request->has_certificate;
        $course->certificate_type = $request->certificate_type;
        $course->promo_video      = $request->promo_video;
        $course->is_featured      = $request->is_featured;

        // IMAGE UPDATE
        if ($request->hasFile('image')) {
            if ($course->image) {
                $old = public_path('storage/'.$course->image);
                if (File::exists($old)) File::delete($old);
            }
            $file = $request->file('image');
            $name = $file->hashName();
            $destination = public_path('storage/courses');
            if (!File::exists($destination)) File::makeDirectory($destination, 0755, true);
            $file->move($destination, $name);
            $course->image = 'courses/'.$name;
        }

        // BANNER UPDATE
        if ($request->hasFile('banner')) {
            if ($course->banner) {
                $old = public_path('storage/'.$course->banner);
                if (File::exists($old)) File::delete($old);
            }
            $file = $request->file('banner');
            $name = $file->hashName();
            $destination = public_path('storage/courses/banners');
            if (!File::exists($destination)) File::makeDirectory($destination, 0755, true);
            $file->move($destination, $name);
            $course->banner = 'courses/banners/'.$name;
        }

        $course->save();

        // SYNC DOCENTES
        if ($request->filled('teacher_ids')) {
            $syncData = [];
            foreach ($request->teacher_ids as $teacherId) {
                $role = $request->input('teacher_role_'.$teacherId, 'colaborador');
                if (!in_array($role, ['principal', 'colaborador', 'invitado'], true)) {
                    $role = 'colaborador';
                }
                $syncData[$teacherId] = ['role' => $role];
            }
            $course->teachers()->sync($syncData);
        } else {
            $course->teachers()->detach();
        }

        return redirect()
            ->route('courses.index')
            ->with('success', 'Curso actualizado correctamente');
    }
}