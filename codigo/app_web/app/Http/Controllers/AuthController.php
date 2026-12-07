<?php
// app_web/app/Http/Controllers/AuthController.php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Customer;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    // Ruta inicial segun el rol del usuario autenticado
    private const ROLE_ROUTES = [
        'admin' => 'admin.panel',
        'waiter' => 'waiter.pos',
        'cook' => 'kitchen.kds',
        'driver' => 'driver.route',
        'customer' => 'customer.order',
    ];

    // Muestra la pantalla de inicio de sesion con la lista de negocios activos
    public function showLogin(): View
    {
        $businesses = Business::where('is_active', true)->orderBy('id')->get();
        return view('login', compact('businesses'));
    }

    // Valida las credenciales contra MySQL 8.0, crea la sesion y redirige por rol
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_slug' => ['required', 'string', 'max:80'],
            'account_type' => ['required', 'in:employee,customer'],
            'email' => ['required', 'email', 'max:180'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'email.required' => 'Introduce tu correo electrónico.',
            'email.email' => 'El formato del correo electrónico no es válido.',
            'password.required' => 'Introduce tu contraseña.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
        ]);

        // 1. Comprueba que el negocio existe y esta activo (aislamiento SaaS)
        $business = Business::where('slug', $data['business_slug'])
            ->where('is_active', true)
            ->first();

        if (!$business) {
            return back()->withInput()->withErrors([
                'auth' => 'El establecimiento seleccionado no existe o no está activo.',
            ]);
        }

        // 2. Busca la cuenta dentro del negocio seleccionado (empleado o cliente)
        $email = strtolower(trim($data['email']));
        $user = $data['account_type'] === 'employee'
            ? Employee::with('station')
                ->where('business_id', $business->id)
                ->where('email', $email)
                ->first()
            : Customer::where('business_id', $business->id)
                ->where('email', $email)
                ->first();

        // 3. Comprueba la contrasena contra el hash BCrypt guardado en MySQL
        if (!$user || !Hash::check($data['password'], $user->password_hash)) {
            return back()->withInput()->withErrors([
                'auth' => 'Correo o contraseña incorrectos para este establecimiento.',
            ]);
        }

        // 4. Impide el acceso si el administrador desactivo la cuenta
        if (!$user->is_active) {
            return back()->withInput()->withErrors([
                'auth' => 'Tu cuenta está desactivada. Consulta con el administrador del local.',
            ]);
        }

        $role = $data['account_type'] === 'employee' ? $user->role : 'customer';

        // 5. Guarda los datos en sesion regenerando su identificador por seguridad
        $request->session()->regenerate();
        session([
            'gh_user' => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'role' => $role,
                'business_id' => $business->id,
                'business_name' => $business->name,
                'business_slug' => $business->slug,
                'station_id' => $user instanceof Employee ? $user->station_id : null,
                'station_name' => ($user instanceof Employee && $user->station) ? $user->station->name : null,
                'commission_per_km' => $user instanceof Employee ? $user->commission_per_km : 0,
            ],
        ]);

        return redirect()->route(self::ROLE_ROUTES[$role] ?? 'customer.order');
    }

    // Cierra la sesion activa de forma segura
    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
