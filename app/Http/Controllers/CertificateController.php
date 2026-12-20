<?php

namespace App\Http\Controllers;

use App\Certificate;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    public function index()
    {
        $certificates = Certificate::with('course')
            ->where('user_id', auth()->id())
            ->latest('issued_at')
            ->get();

        return view('certificates.index', compact('certificates'));
    }

    public function lookup(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:40',
        ]);

        return redirect()->route('certificates.verify', strtoupper(trim($data['code'])));
    }

    public function verify($code)
    {
        $certificate = Certificate::with(['user', 'course'])
            ->where('code', strtoupper(trim($code)))
            ->first();

        return view('certificates.verify', compact('certificate', 'code'));
    }

    public function show(Certificate $certificate)
    {
        $user = auth()->user();

        abort_unless($user && $user->role === 'student', 403);
        abort_unless((int) $certificate->user_id === (int) $user->id, 404);

        $certificate->load(['user', 'course']);

        return view('certificates.show', compact('certificate'));
    }
}