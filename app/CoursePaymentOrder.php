<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CoursePaymentOrder extends Model
{
    protected $fillable = [
        'order_id',
        'user_id',
        'course_id',
        'amount',
        'currency',
        'status',
        'transaction_uuid',
        'paid_at',
    ];

    protected $dates = ['paid_at'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}