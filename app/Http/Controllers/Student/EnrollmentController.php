<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Mail\CourseEnrollmentMail;

class EnrollmentController extends Controller
{
    public function enroll(Request $request, Course $course)
    {
        $user = auth()->user();
        abort_unless($user && $user->role === 'student', 403, 'No autorizado.');
        abort_unless($course->status, 404);

        $alreadyEnrolled = $user->courses()->where('course_id', $course->id)->exists();

        if ($alreadyEnrolled && $course->is_paid && $course->isPaidBy($user)) {
            return back()->with('info', 'Ya estás inscrito en este curso.');
        }

        if ($alreadyEnrolled && !$course->is_paid) {
            $user->courses()->updateExistingPivot($course->id, [
                'is_paid' => true,
                'updated_at' => now(),
            ]);

            return redirect()->route('alumno.mis-courses')
                ->with('success', 'Tu acceso al curso gratuito está habilitado.');
        }

        if ($alreadyEnrolled) {
            return redirect()->route('alumno.mis-courses')
                ->with('info', 'Ya tienes acceso a las clases gratuitas de este curso.');
        }

        // Los cursos pagados permiten una inscripción de prueba, pero nunca se marca como pagada.
        if ($course->is_paid && !$course->syllabus()->where('is_preview', true)->exists()) {
            return redirect()->route('alumno.checkout', $course->id)
                ->with('info', 'Este curso no tiene clases gratuitas habilitadas. Puedes continuar con el pago para acceder.');
        }

        DB::transaction(function () use ($user, $course) {
            $user->courses()->attach($course->id, [
                'enrolled_at' => now(),
                'is_paid' => !$course->is_paid,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        try {
            Mail::to($user->email)->send(new CourseEnrollmentMail($user, $course));
        } catch (\Throwable $exception) {
            Log::warning('Inscripción registrada, pero no se pudo enviar el correo.', [
                'user_id' => $user->id,
                'course_id' => $course->id,
                'exception' => $exception->getMessage(),
            ]);
        }

        return redirect()->route('alumno.mis-courses')
            ->with('success', $course->is_paid
                ? 'Ya puedes acceder a las clases gratuitas disponibles. Completa el pago para desbloquear el curso.'
                : 'Te inscribiste correctamente al curso.');
    }

    public function myCourses()
    {
        $courses = auth()->user()->courses()->latest()->get();
        return view('student.courses.index', compact('courses'));
    }
}