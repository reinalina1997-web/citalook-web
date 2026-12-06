<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegistro()
    {
        return view('auth.registro');
    }

    public function registro(Request $request)
    {
        $request->validate([
            'role_has_user' => 'required|in:cliente,profesional',
            'name'          => 'required|string|max:45',
            'lastname'      => 'required|string|max:45',
            'dni'           => 'required|numeric',
            'phone'         => 'required|string|max:45',
            'email_user'    => 'required|email|unique:USER,email_user',
            'password_user' => 'required|min:8|confirmed',
        ], [
            'email_user.unique'       => 'Este correo ya está registrado en CitaLook.',
            'password_user.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        try {
            DB::beginTransaction();

            $idUser = DB::table('USER')->insertGetId([
                'email_user'      => $request->email_user,
                'password_user'   => Hash::make($request->password_user),
                'role_has_user'   => $request->role_has_user,
                'status_user'     => 1,
                'created_at_user' => now(),
            ]);

            if ($request->role_has_user === 'cliente') {
                $idPerfil = DB::table('CUSTOMER')->insertGetId([
                    'dni_customer'               => $request->dni,
                    'name_customer'              => $request->name,
                    'lastname_customer'          => $request->lastname,
                    'phone_customer'             => $request->phone,
                    'registration_date_customer' => now()->toDateString(),
                    'status_customer'            => 1,
                    'USER_id_user'               => $idUser,
                ]);
                $ruta = 'dashboard.cliente';
            } else {
                $idPerfil = DB::table('PROFESSIONAL')->insertGetId([
                    'name_professional'        => $request->name,
                    'lastname_professional'    => $request->lastname,
                    'dni_professional'         => $request->dni,
                    'phone_professional'       => $request->phone,
                    'experience_professional'  => $request->experience_professional,
                    'professional_card_number' => $request->professional_card_number,
                    'description_professional' => $request->description_professional,
                    'status_professional'      => 1,
                    'USER_id_user'             => $idUser,
                ]);
                $ruta = 'dashboard.profesional';
            }

            DB::commit();

            session(['usuario' => [
                'id_user'   => $idUser,
                'id_perfil' => $idPerfil,
                'nombre'    => $request->name . ' ' . $request->lastname,
                'rol'       => $request->role_has_user,
            ]]);

            return redirect()->route($ruta);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error al registrar en BD: ' . $e->getMessage());
        }
    }

    public function login(Request $request)
    {
        $request->validate([
            'email_user'    => 'required|email',
            'password_user' => 'required',
        ]);

        // 1. Buscar el usuario en la tabla USER
        $user = DB::table('USER')
            ->where('email_user', $request->email_user)
            ->first();

        if (!$user || !Hash::check($request->password_user, $user->password_user)) {
            return back()->withInput()->with('error', 'Correo o contraseña incorrectos.');
        }

        // 2. Validar estrictamente que status_user sea 1 (si es 0, bloquear acceso)
        if ((int) $user->status_user !== 1) {
            return back()->withInput()->with('error', 'Tu cuenta se encuentra inactiva (estado 0). Contacta al administrador.');
        }

        // 3. Validar también el estado en su tabla de perfil (CUSTOMER / PROFESSIONAL)
        $rol = strtolower($user->role_has_user);

        if ($rol === 'cliente') {
            $perfil = DB::table('CUSTOMER')->where('USER_id_user', $user->id_user)->first();
            if (!$perfil || (int) $perfil->status_customer !== 1) {
                return back()->withInput()->with('error', 'Tu perfil de cliente está inactivo.');
            }
            $idPerfil = $perfil->id_customer;
            $nombre   = $perfil->name_customer . ' ' . $perfil->lastname_customer;
            $ruta     = 'dashboard.cliente';

        } elseif ($rol === 'profesional') {
            $perfil = DB::table('PROFESSIONAL')->where('USER_id_user', $user->id_user)->first();
            if (!$perfil || (int) $perfil->status_professional !== 1) {
                return back()->withInput()->with('error', 'Tu perfil profesional está inactivo o pendiente de activación.');
            }
            $idPerfil = $perfil->id_professional;
            $nombre   = $perfil->name_professional . ' ' . $perfil->lastname_professional;
            $ruta     = 'dashboard.profesional';

        } else {
            $perfil = DB::table('ADMINISTRATIVE')->where('USER_id_user', $user->id_user)->first();
            if (!$perfil) {
                return back()->withInput()->with('error', 'No se encontró el perfil de administrador.');
            }
            $idPerfil = $perfil->id_administrative;
            $nombre   = $perfil->name_administrative . ' ' . ($perfil->lastname_administrative ?? '');
            $ruta     = 'dashboard.admin';
        }

        session(['usuario' => [
            'id_user'   => $user->id_user,
            'id_perfil' => $idPerfil,
            'nombre'    => trim($nombre),
            'rol'       => $rol,
        ]]);

        return redirect()->route($ruta);
    }

    public function logout()
    {
        session()->forget('usuario');
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('login')->with('ok', 'Has cerrado sesión correctamente.');
    }
}
