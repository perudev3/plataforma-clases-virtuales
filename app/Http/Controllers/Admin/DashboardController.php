<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\User;
use App\Course;
use App\CoursePaymentOrder;

class DashboardController extends Controller
{
    public function index()
    {
        $studentsCount = User::where('role', 'student')->count();
        $teachersCount = User::where('role', 'teacher')->count();
        $coursesCount = Course::count();
        $paidOrdersCount = CoursePaymentOrder::where('status', 'paid')->count();

        return view('admin.dashboard', compact(
            'studentsCount',
            'teachersCount',
            'coursesCount',
            'paidOrdersCount'
        ));
    }
}