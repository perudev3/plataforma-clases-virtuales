<?php

namespace App;

use Illuminate\Support\Facades\Storage;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'lastname',
        'dni',
        'email',
        'whatsapp',
        'photo',
        'academic_level',
        'role',
        'password',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /** URL pública de la foto de perfil, compatible con URLs externas y archivos locales. */
    public function getPhotoUrlAttribute()
    {
        if (!$this->photo) {
            return null;
        }

        $value = trim($this->photo);

        if (preg_match('/^(https?:)?\\/\\//i', $value)) {
            return $value;
        }

        $path = ltrim($value, '/');
        $path = preg_replace('#^(?:Laravel/public/)?storage/#i', '', $path);
        $path = preg_replace('#^public/#i', '', $path);

        return Storage::disk('public')->url($path);
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class)
            ->withPivot(['enrolled_at', 'is_paid'])
            ->withTimestamps();
    }

    public function teachingCourses()
    {
        return $this->belongsToMany(Course::class, 'course_teacher', 'teacher_id', 'course_id')
            ->withPivot('role')->withTimestamps();
    }

    public function completedLessons()
    {
        return $this->belongsToMany(\App\Syllabus::class, 'lesson_user', 'user_id', 'syllabus_id')
                    ->withPivot('course_id')
                    ->withTimestamps();
    }

}
