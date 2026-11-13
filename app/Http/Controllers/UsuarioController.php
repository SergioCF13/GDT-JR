<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\StoreUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', ['usuarios' => User::query()->latest('id')->paginate(15)]);
    }

    public function create(): View
    {
        return view('usuarios.form', ['usuario' => new User, 'heading' => 'Crear usuario']);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $attributes['password'] = Hash::make($attributes['password']);
        User::query()->create($attributes);

        return redirect()->route('usuarios.index')->with('status', 'Usuario creado correctamente.');
    }

    public function edit(User $usuario): View
    {
        return view('usuarios.form', ['usuario' => $usuario, 'heading' => 'Editar usuario']);
    }

    public function update(StoreUserRequest $request, User $usuario): RedirectResponse
    {
        $attributes = $request->safe()->except('password');
        $role = $attributes['role'];

        if ($usuario->isAdministrator() && $role !== User::ROLE_ADMINISTRATOR
            && User::query()->where('role', User::ROLE_ADMINISTRATOR)->count() === 1) {
            return back()->withErrors(['role' => 'No se puede quitar el rol del único administrador.'])->withInput();
        }

        if ($request->filled('password')) {
            $attributes['password'] = Hash::make((string) $request->validated('password'));
        }

        $usuario->update($attributes);

        return redirect()->route('usuarios.index')->with('status', 'Usuario actualizado correctamente.');
    }
}
