<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use App\User;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Mail\LoginLinkMail;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = RouteServiceProvider::HOME;

    public function login(Request $request)
    {
        $request->validate(['email' => 'required|email|max:255']);
        $user = User::where('email', strtolower(trim($request->email)))->first();

        if ($user) {
            $token = bin2hex(random_bytes(32));
            Cache::put('login_link_' . $token, $user->id, now()->addMinutes(10));
            $url = URL::temporarySignedRoute('login.verify', now()->addMinutes(10), ['email' => $user->email, 'token' => $token]);

            try {
                Mail::to($user->email)->send(new LoginLinkMail($url));
            } catch (\Throwable $exception) {
                Log::error('No se pudo enviar el enlace de acceso.', [
                    'user_id' => $user->id,
                    'exception' => $exception->getMessage(),
                ]);

                return back()->withInput($request->only('email'))
                    ->withErrors(['email' => 'No se pudo enviar el enlace. Inténtalo nuevamente.']);
            }
        }

        return back()->with('status', 'Si el correo está registrado, recibirás un enlace de acceso válido durante 10 minutos.');
    }

    public function verify(Request $request)
    {
        $token = (string) $request->query('token');
        abort_unless($token !== '', 403, 'El enlace de acceso no es válido.');
        $userId = Cache::pull('login_link_' . $token);
        abort_unless($userId, 403, 'El enlace de acceso ya fue utilizado o venció.');
        $user = User::where('id', $userId)->where('email', $request->query('email'))->firstOrFail();
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended($this->redirectPath());
    }

    protected function sendFailedLoginResponse(Request $request)
    {
        throw \Illuminate\Validation\ValidationException::withMessages([
            'email' => ['No fue posible iniciar sesión. Solicita un nuevo enlace de acceso.'],
        ]);
    }

    public function __construct()
    {
        $this->middleware('guest')->except(['logout', 'verify']);
        $this->middleware('throttle:5,1')->only('login');
    }
}