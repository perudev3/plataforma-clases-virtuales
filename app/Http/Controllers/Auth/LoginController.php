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
            $url = URL::temporarySignedRoute('login.verify', now()->addMinutes(10), ['email' => $user->email]);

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
        $user = User::where('email', $request->query('email'))->firstOrFail();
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
    }
}