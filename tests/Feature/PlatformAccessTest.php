<?php

namespace Tests\Feature;

use App\Course;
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

        $this->get($loginUrl)->assertRedirect(route('alumno.courses.index'));
        $this->assertAuthenticatedAs($user);
        $this->get($loginUrl)->assertForbidden();
    }

    public function test_student_cannot_enroll_in_a_paid_course_without_payment()
    {
        $admin = factory(User::class)->create(['role' => 'admin']);
        $student = factory(User::class)->create(['role' => 'student']);
        $course = $this->createCourse($admin);

        $response = $this->actingAs($student)
            ->post(route('alumno.courses.enroll', $course->id));

        $response->assertRedirect(route('alumno.checkout', $course->id));
        $this->assertDatabaseMissing('course_user', [
            'course_id' => $course->id,
            'user_id' => $student->id,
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
    }
}