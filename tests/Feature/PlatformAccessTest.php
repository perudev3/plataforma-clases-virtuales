<?php

namespace Tests\Feature;

use App\Course;
use App\Certificate;
use App\Mail\LoginLinkMail;
use App\Syllabus;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PlatformAccessTest extends TestCase
{
    use RefreshDatabase;

    private function createCourse(User $owner, array $attributes = [])
    {
        return Course::create(array_merge([
            'title' => 'Curso de prueba',
            'slug' => 'curso-prueba-' . uniqid(),
            'description' => 'Descripción de prueba',
            'programa' => 'curso',
            'is_paid' => true,
            'price' => 100,
            'currency' => 'PEN',
            'status' => true,
            'user_id' => $owner->id,
        ], $attributes));
    }

    public function test_email_request_does_not_authenticate_without_opening_signed_link()
    {
        Mail::fake();
        $user = factory(User::class)->create();

        $response = $this->post(route('login'), ['email' => $user->email]);

        $response->assertRedirect();
        $this->assertGuest();
        $loginUrl = null;
        Mail::assertSent(LoginLinkMail::class, function ($mail) use (&$loginUrl) {
            $loginUrl = $mail->loginUrl;
            return true;
        });

        $this->get($loginUrl)->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->get($loginUrl)->assertForbidden();
    }


    public function test_teacher_can_open_assigned_courses_panel()
    {
        $teacher = factory(User::class)->create(['role' => 'teacher']);

        $this->actingAs($teacher)
            ->get(route('docente.courses.index'))
            ->assertOk();

        $this->actingAs($teacher)
            ->get(route('docente.dashboard'))
            ->assertRedirect(route('docente.courses.index'));
    }

    public function test_paid_course_trial_enrollment_never_marks_the_course_as_paid()
    {
        $admin = factory(User::class)->create(['role' => 'admin']);
        $student = factory(User::class)->create(['role' => 'student']);
        $course = $this->createCourse($admin);
        Syllabus::create([
            'course_id' => $course->id,
            'title' => 'Clase de prueba',
            'description' => 'Contenido de muestra',
            'duration' => 20,
            'type' => 'video',
            'video_url' => 'https://www.youtube.com/watch?v=abcdefghijk',
            'is_preview' => true,
            'order' => 1,
        ]);

        $response = $this->actingAs($student)
            ->post(route('alumno.courses.enroll', $course->id));

        $response->assertRedirect(route('alumno.mis-courses'));
        $this->assertDatabaseHas('course_user', [
            'course_id' => $course->id,
            'user_id' => $student->id,
            'is_paid' => 0,
        ]);
    }


    public function test_trial_student_cannot_complete_a_locked_lesson()
    {
        $admin = factory(User::class)->create(['role' => 'admin']);
        $student = factory(User::class)->create(['role' => 'student']);
        $course = $this->createCourse($admin);

        $student->courses()->attach($course->id, [
            'enrolled_at' => now(),
            'is_paid' => false,
        ]);

        $lesson = Syllabus::create([
            'course_id' => $course->id,
            'title' => 'Clase bloqueada',
            'description' => 'Contenido de pago',
            'duration' => 30,
            'type' => 'video',
            'video_url' => 'https://www.youtube.com/watch?v=abcdefghijk',
            'is_preview' => false,
            'order' => 4,
        ]);

        $this->actingAs($student)
            ->post(route('alumno.lessons.complete', [$course->id, $lesson->id]))
            ->assertForbidden();

        $this->assertDatabaseMissing('lesson_user', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'syllabus_id' => $lesson->id,
        ]);
    }

    public function test_completed_lesson_persists_its_course_relationship()
    {
        $admin = factory(User::class)->create(['role' => 'admin']);
        $student = factory(User::class)->create(['role' => 'student']);
        $course = $this->createCourse($admin);

        $student->courses()->attach($course->id, [
            'enrolled_at' => now(),
            'is_paid' => true,
        ]);

        $lesson = Syllabus::create([
            'course_id' => $course->id,
            'title' => 'Primera clase',
            'description' => 'Contenido',
            'duration' => 30,
            'type' => 'video',
            'video_url' => 'https://www.youtube.com/watch?v=abcdefghijk',
            'is_preview' => false,
            'order' => 1,
        ]);

        $response = $this->actingAs($student)->post(
            route('alumno.lessons.complete', [$course->id, $lesson->id])
        );

        $response->assertRedirect();
        $this->assertDatabaseHas('lesson_user', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'syllabus_id' => $lesson->id,
        ]);

        $this->assertDatabaseHas('certificates', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        $certificate = Certificate::where('user_id', $student->id)->where('course_id', $course->id)->firstOrFail();
        $this->actingAs($student)
            ->get(route('alumno.certificates.show', $certificate->id))
            ->assertOk()
            ->assertSee(e($student->name . ' ' . $student->lastname))
            ->assertSee(e($course->title));

        $this->get(route('certificates.verify', $certificate->code))
            ->assertOk()
            ->assertSee('Certificado válido')
            ->assertSee(e($student->name . ' ' . $student->lastname))
            ->assertSee(e($course->title));
    }

    public function test_free_course_allows_all_enrolled_lessons_and_issues_certificate()
    {
        $admin = factory(User::class)->create(['role' => 'admin']);
        $student = factory(User::class)->create(['role' => 'student']);
        $course = $this->createCourse($admin, [
            'is_paid' => false,
            'has_certificate' => true,
        ]);

        $student->courses()->attach($course->id, [
            'enrolled_at' => now(),
            'is_paid' => true,
        ]);

        $lesson = Syllabus::create([
            'course_id' => $course->id,
            'title' => 'Clase gratuita',
            'description' => 'Contenido',
            'duration' => 30,
            'type' => 'video',
            'video_url' => 'https://www.youtube.com/watch?v=abcdefghijk',
            'is_preview' => false,
            'order' => 1,
        ]);

        $this->assertTrue($course->canAccessLesson($student, $lesson));

        $response = $this->actingAs($student)
            ->post(route('alumno.lessons.complete', [$course->id, $lesson->id]));

        $certificate = Certificate::where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->firstOrFail();

        $response->assertRedirect(route('alumno.certificates.show', $certificate->id));

        $this->assertDatabaseHas('certificates', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_paid_status_is_checked_against_the_correct_course_enrollment()
    {
        $admin = factory(User::class)->create(['role' => 'admin']);
        $student = factory(User::class)->create(['role' => 'student']);
        $course = $this->createCourse($admin);

        $student->courses()->attach($course->id, [
            'enrolled_at' => now(),
            'is_paid' => true,
        ]);

        $this->assertTrue($course->isPaidBy($student));
    }

}
