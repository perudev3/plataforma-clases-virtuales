<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Course;
use App\CoursePaymentOrder;
use App\Certificate;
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

    private function paymentHmacKey()
    {
        return app()->environment('production')
            ? config('services.izipay.clave_hmac_sha_prod')
            : config('services.izipay.clave_hmac_sha_test');
    }

    public function show(Course $course)
    {
        $user = auth()->user();
        if (!$user) {
            return redirect()->guest(route('login'));
        }
        abort_unless($user->role === 'student', 403);
        abort_unless($course->status, 404);

        if (!$course->is_paid || $course->isPaidBy($user)) {
            return redirect()->route('alumno.courses.index');
        }

        return view('checkout', compact('course'));
    }

    public function pay(Course $course)
    {
        $user = auth()->user();
        abort_unless($user && $user->role === 'student', 403);
        abort_unless($course->status, 404);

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

        if (!$user->dni || !$user->whatsapp || !$user->name || !$user->lastname) {
            return redirect()->route('alumno.perfil')
                ->with('error', 'Completa tu DNI y número de WhatsApp en el perfil antes de pagar.');
        }

        $currency = strtoupper($course->currency ?: 'PEN');
        $orderId = 'COURSE_' . $course->id . '_USER_' . $user->id . '_' . strtoupper(bin2hex(random_bytes(6)));

        $order = CoursePaymentOrder::create([
            'order_id' => $orderId,
            'user_id' => $user->id,
            'course_id' => $course->id,
            'amount' => $amountInCents,
            'currency' => $currency,
            'status' => 'pending',
        ]);

        try {
            $response = Http::timeout(20)
                ->withBasicAuth(config('services.izipay.username'), $this->paymentPassword())
                ->post(config('services.izipay.url') ?: 'https://api.micuentaweb.pe/api-payment/V4/Charge/CreatePayment', [
                    'amount' => $amountInCents,
                    'currency' => $currency,
                    'orderId' => $orderId,
                    'customer' => [
                        'email' => $user->email,
                        'billingDetails' => [
                            'firstName' => $user->name,
                            'lastName' => $user->lastname,
                            'phoneNumber' => $user->whatsapp,
                            'identityType' => 'DNI',
                            'identityCode' => $user->dni,
                        ],
                    ],
                ]);
        } catch (\Throwable $exception) {
            $order->update(['status' => 'failed']);
            Log::error('Error de conexión al crear pago Izipay.', [
                'order_id' => $orderId,
                'exception' => $exception->getMessage(),
            ]);

            return back()->with('error', 'No fue posible conectar con la pasarela de pago. Inténtalo nuevamente.');
        }

        if (!$response->successful()) {
            $order->update(['status' => 'failed']);
            return back()->with('error', 'No fue posible conectar con la pasarela de pago. Inténtalo nuevamente.');
        }

        $data = $response->json();
        $formToken = data_get($data, 'answer.formToken');

        if (data_get($data, 'status') !== 'SUCCESS' || !$formToken) {
            $order->update(['status' => 'failed']);
            return back()->with('error', 'Izipay no pudo generar el formulario de pago.');
        }

        $publicKey = app()->environment('production')
            ? config('services.izipay.key_public_prod')
            : config('services.izipay.key_public_test');

        if (!$publicKey) {
            $order->update(['status' => 'failed']);
            return back()->with('error', 'La pasarela de pago no está configurada correctamente.');
        }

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

        if (!$this->checkHash($data, $this->paymentHmacKey())) {
            return response('Firma de Izipay inválida.', 401);
        }

        $answer = json_decode($data['kr-answer'], true);
        if (!is_array($answer)) {
            return response('Notificación inválida.', 422);
        }

        $orderId = data_get($answer, 'orderDetails.orderId');
        $order = CoursePaymentOrder::where('order_id', $orderId)->first();

        if (!$order) {
            return response('Orden no encontrada.', 404);
        }

        if ($order->status === 'paid') {
            return response('OK', 200);
        }

        if (data_get($answer, 'orderStatus') !== 'PAID') {
            return response('Pago no confirmado.', 200);
        }

        if (!preg_match('/^COURSE_(\d+)_USER_(\d+)_([A-F0-9]+)$/', (string) $orderId, $matches)
            || (int) $matches[1] !== (int) $order->course_id
            || (int) $matches[2] !== (int) $order->user_id) {
            return response('Orden no válida.', 422);
        }

        $paidAmount = data_get($answer, 'transactions.0.amount');
        $transactionUuid = data_get($answer, 'transactions.0.uuid');
        $paidCurrency = data_get($answer, 'orderDetails.currency')
            ?: data_get($answer, 'transactions.0.currency');

        if ($paidAmount === null || (int) $paidAmount !== (int) $order->amount) {
            return response('Importe no coincide.', 422);
        }

        if ($paidCurrency && strtoupper($paidCurrency) !== strtoupper($order->currency)) {
            return response('Moneda no coincide.', 422);
        }

        if (!$transactionUuid) {
            return response('La transacción no contiene identificador.', 422);
        }

        if (CoursePaymentOrder::where('transaction_uuid', $transactionUuid)
            ->where('id', '<>', $order->id)->exists()) {
            return response('La transacción ya fue procesada.', 409);
        }

        DB::transaction(function () use ($order, $transactionUuid) {
            $lockedOrder = CoursePaymentOrder::whereKey($order->id)->lockForUpdate()->first();

            if ($lockedOrder->status === 'paid') {
                return;
            }

            $course = Course::findOrFail($lockedOrder->course_id);
            $user = User::findOrFail($lockedOrder->user_id);

            abort_unless($user->role === 'student' && $course->is_paid, 422);

            $pivotExists = $user->courses()->where('course_id', $course->id)->exists();
            $pivotData = [
                'enrolled_at' => now(),
                'is_paid' => true,
                'updated_at' => now(),
            ];

            if ($pivotExists) {
                $user->courses()->updateExistingPivot($course->id, $pivotData);
            } else {
                $user->courses()->attach($course->id, $pivotData + ['created_at' => now()]);
            }

            $lockedOrder->update([
                'status' => 'paid',
                'transaction_uuid' => $transactionUuid,
                'paid_at' => now(),
            ]);

            $totalLessons = $course->syllabus()->count();
            $completedLessons = $user->completedLessons()
                ->wherePivot('course_id', $course->id)
                ->count();

            if ($course->has_certificate && $totalLessons > 0 && $completedLessons >= $totalLessons) {
                Certificate::firstOrCreate(
                    ['user_id' => $user->id, 'course_id' => $course->id],
                    [
                        'code' => 'ESIPEC-' . strtoupper(bin2hex(random_bytes(6))),
                        'issued_at' => now(),
                    ]
                );
            }
        });

        return response('OK', 200);
    }
}