<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Course;
use App\Syllabus;
use App\Certificate;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $query = Course::where('status', true);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where('title', 'like', '%' . $search . '%');
        }

        if ($request->filled('programa')) {
            $query->where('programa', $request->programa);
        }

        $courses = $query->latest()->paginate(12)->appends($request->only('search', 'programa'));
        return view('student.courses.explore', compact('courses'));
    }

    public function show(Course $course)
    {
        $user = auth()->user();
        abort_unless($user->courses()->where('course_id', $course->id)->exists(), 403);
        return redirect()->route('alumno.courses.progress', $course->id);
    }

    public function progress(Course $course, Request $request)
    {
        $user = auth()->user();
        abort_unless($user->courses()->where('course_id', $course->id)->exists(), 403);

        $lessons = $course->syllabus()->orderBy('order')->orderBy('id')->get();

        if ($lessons->isEmpty()) {
            return view('student.courses.ProgressCourse', [
                'course' => $course, 'syllabus' => $lessons, 'currentLesson' => null,
                'prevLesson' => null, 'nextLesson' => null, 'completedCount' => 0,
                'totalCount' => 0, 'progressPercent' => 0,
            ]);
        }

        if ($request->filled('lesson')) {
            $currentLesson = $lessons->firstWhere('id', (int) $request->query('lesson'));
            abort_unless($currentLesson, 404);
        } else {
            $currentLesson = $course->isPaidBy($user)
                ? $lessons->first()
                : $lessons->firstWhere('is_preview', true);

            if (!$currentLesson) {
                return redirect()->route('alumno.checkout', $course->id)
                    ->with('info', 'No hay clases gratuitas habilitadas para este curso.');
            }
        }

        if (!$course->canAccessLesson($user, $currentLesson)) {
            return redirect()->route('alumno.checkout', $course->id)
                ->with('error', 'Debes completar el pago para acceder a esta lección.');
        }

        $currentIndex = $lessons->search(function ($lesson) use ($currentLesson) {
            return (int) $lesson->id === (int) $currentLesson->id;
        });

        $completedIds = $user->completedLessons()->whereIn('syllabus_id', $lessons->pluck('id'))->pluck('syllabus_id');
        $completedCount = $completedIds->count();
        $totalCount = $lessons->count();

        return view('student.courses.ProgressCourse', [
            'course' => $course,
            'syllabus' => $lessons,
            'currentLesson' => $currentLesson,
            'prevLesson' => $currentIndex > 0 ? $lessons[$currentIndex - 1] : null,
            'nextLesson' => $currentIndex < $totalCount - 1 ? $lessons[$currentIndex + 1] : null,
            'completedCount' => $completedCount,
            'totalCount' => $totalCount,
            'progressPercent' => $totalCount ? (int) round(($completedCount / $totalCount) * 100) : 0,
        ]);
    }

    public function completeLesson(Course $course, Syllabus $lesson)
    {
        $user = auth()->user();
        abort_unless($user->courses()->where('course_id', $course->id)->exists(), 403);
        abort_unless((int) $lesson->course_id === (int) $course->id, 404);
        abort_unless($course->canAccessLesson($user, $lesson), 403, 'Debes pagar el curso para completar esta lección.');

        $user->completedLessons()->syncWithoutDetaching([
            $lesson->id => ['course_id' => $course->id],
        ]);

        $totalLessons = $course->syllabus()->count();
        $completedLessons = $user->completedLessons()
            ->wherePivot('course_id', $course->id)
            ->count();

        if ($course->has_certificate && $totalLessons > 0
            && $completedLessons >= $totalLessons
            && (!$course->is_paid || $course->isPaidBy($user))) {
            $certificate = Certificate::firstOrCreate(
                ['user_id' => $user->id, 'course_id' => $course->id],
                [
                    'code' => 'ESIPEC-' . strtoupper(bin2hex(random_bytes(6))),
                    'issued_at' => now(),
                ]
            );

            return redirect()->route('alumno.certificates.show', $certificate->id)
                ->with('success', '¡Felicitaciones! Has completado el curso y tu certificado está disponible.');
        }

        return redirect()->route('alumno.courses.progress', [
            'course' => $course->id,
            'lesson' => $lesson->id,
        ])->with('success', '¡Clase marcada como completada!');
    }
}