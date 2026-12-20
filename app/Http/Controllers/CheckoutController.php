<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Course;
use App\User;

class CheckoutController extends Controller
{
    private function amountInCents(Course $course)
    {
        $price = $course->price_display === 'regular' || !$course->discount_price
            ? $course->price
            : $course->discount_price;

        return (int) round(((float) $price) * 100);
    }

    private function paymentPassword()
    {
        return app()->environment('production')
            ? config('services.izipay.password_prod')
            : config('services.izipay.password_test');
    }

    public function show(Course $course)
    {
        abort_unless(auth()->check(), 403);
        if (!$course->is_paid) {
            return redirect()->route('alumno.courses.index');
        }
        return view('checkout', compact('course'));
    }

    public function pay(Course $course)
    {
        $user = auth()->user();
        abort_unless($user && $user->role === 'student', 403);

        if (!$course->is_paid) {
            return redirect()->route('alumno.courses.index');
        }
        if ($course->isPaidBy($user)) {
            return redirect()->route('alumno.mis-courses')->with('info', 'Este curso ya está pagado.');
        }

        $amountInCents = $this->amountInCents($course);
        if ($amountInCents <= 0) {
            return back()->with('error', 'El precio del curso no es válido.');
        }

        $orderId = 'COURSE_' . $course->id . '_USER_' . $user->id . '_' . strtoupper(bin2hex(random_bytes(6)));

        $response = Http::withBasicAuth(
            config('services.izipay.username'),
            $this->paymentPassword()
        )->post('https://api.micuentaweb.pe/api-payment/V4/Charge/CreatePayment', [
            'amount' => $amountInCents,
            'currency' => $course->currency ?: 'PEN',
            'orderId' => $orderId,
            'customer' => ['email' => $user->email],
        ]);

        if (!$response->successful()) {
            return back()->with('error', 'No fue posible conectar con la pasarela de pago. Inténtalo nuevamente.');
        }

        $data = $response->json();
        $formToken = data_get($data, 'answer.formToken');
        if (data_get($data, 'status') !== 'SUCCESS' || !$formToken) {
            return back()->with('error', 'Izipay no pudo generar el formulario de pago.');
        }

        $publicKey = app()->environment('production')
            ? config('services.izipay.key_public_prod')
            : config('services.izipay.key_public_test');

        return view('izipay.payment', compact('formToken', 'publicKey'));
    }

    private function checkHash(array $data, $key)
    {
        if (empty($key) || empty($data['kr-answer']) || empty($data['kr-hash'])) {
            return false;
        }

        $answer = str_replace('\/', '/', $data['kr-answer']);
        $expected = hash_hmac('sha256', $answer, $key);
        return hash_equals($expected, $data['kr-hash']);
    }

    public function webhook(Request $request)
    {
        $data = $request->all();
        if (!$this->checkHash($data, $this->paymentPassword())) {
            return response('Firma de Izipay inválida.', 401);
        }

        $answer = json_decode($data['kr-answer'], true);
        if (!is_array($answer) || data_get($answer, 'orderStatus') !== 'PAID') {
            return response('Notificación recibida.', 200);
        }

        $orderId = data_get($answer, 'orderDetails.orderId');
        if (!preg_match('/^COURSE_(\d+)_USER_(\d+)_([A-F0-9]+)$/', (string) $orderId, $matches)) {
            return response('Orden no válida.', 422);
        }

        $course = Course::find($matches[1]);
        $user = User::find($matches[2]);
        if (!$course || !$user || $user->role !== 'student' || !$course->is_paid) {
            return response('Orden no encontrada.', 404);
        }

        $paidAmount = data_get($answer, 'transactions.0.amount');
        if ($paidAmount !== null && (int) $paidAmount !== $this->amountInCents($course)) {
            return response('Importe no coincide.', 422);
        }

        DB::transaction(function () use ($user, $course) {
            $pivot = $user->courses()->where('course_id', $course->id)->exists();
            $values = ['enrolled_at' => now(), 'is_paid' => true, 'updated_at' => now()];
            if ($pivot) {
                $user->courses()->updateExistingPivot($course->id, $values);
            } else {
                $user->courses()->attach($course->id, $values + ['created_at' => now()]);
            }
        });

        return response('OK', 200);
    }
}