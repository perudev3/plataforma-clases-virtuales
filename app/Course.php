<?php

namespace App;

use Illuminate\Support\Facades\Storage;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'subtitle',
        'description',
        'directed_to',
        'is_paid',
        'price',
        'discount_price',
        'price_display',
        'currency',
        'start_date',
        'duration_weeks',
        'hours',
        'modality',
        'has_certificate',
        'certificate_type',
        'has_qr',
        'status',
        'user_id',
        'programa',
        'image',
        'banner',
        'promo_video',

        // NUEVOS
        'is_featured',
        'class_days',
        'start_time',
        'end_time'
    ];

    protected $casts = [
        'start_date' => 'date',
        'is_featured' => 'boolean',
        'is_paid' => 'boolean',
        'has_certificate' => 'boolean',
    ];


    /** URL pública de la imagen, compatible con URLs externas y archivos del disco public. */
    public function getImageUrlAttribute()
    {
        return $this->publicImageUrl($this->image);
    }

    /** URL pública del banner, compatible con URLs externas y archivos del disco public. */
    public function getBannerUrlAttribute()
    {
        return $this->publicImageUrl($this->banner);
    }

    private function publicImageUrl($value)
    {
        if (!$value) {
            return null;
        }

        $value = trim($value);

        if (preg_match('/^(https?:)?\\/\\//i', $value)) {
            return $value;
        }

        $path = ltrim($value, '/');
        $path = preg_replace('#^(?:Laravel/public/)?storage/#i', '', $path);
        $path = preg_replace('#^public/#i', '', $path);

        return Storage::disk('public')->url($path);
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function students()
    {
        return $this->belongsToMany(User::class)
            ->withPivot('enrolled_at')
            ->withTimestamps();
    }

    public function syllabus()
    {
        return $this->hasMany(Syllabus::class)
            ->orderBy('order');
    }

    public function users()
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['enrolled_at', 'is_paid'])
            ->withTimestamps();
    }

    public function isPaidBy(User $user): bool
    {
        return $this->users()
            ->wherePivot('user_id', $user->id)
            ->wherePivot('is_paid', true)
            ->exists();
    }

    public function canAccessLesson(User $user, Syllabus $lesson): bool
    {
        if (!$this->is_paid || $this->isPaidBy($user)) {
            return true;
        }

        return (bool) $lesson->is_preview;
    }

    public function reviews()
    {
        return $this->hasMany(\App\Review::class);
    }
    
    public function teachers()
	{
	    return $this->belongsToMany(User::class, 'course_teacher', 'course_id', 'teacher_id')
	                ->withPivot('role')
	                ->withTimestamps();
	}

}
