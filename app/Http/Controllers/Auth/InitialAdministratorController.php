<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CreateInitialAdministratorRequest;
use App\Models\Configuracion;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InitialAdministratorController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (User::query()->exists()) {
            return redirect()->route('login');
        }

        return view('auth.initial-administrator');
    }

    public function store(CreateInitialAdministratorRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            Configuracion::query()->firstOrCreate(['id' => 1]);
            Configuracion::query()->lockForUpdate()->findOrFail(1);
            abort_if(User::query()->exists(), 404);

            return User::query()->create([
                ...$request->safe()->only(['name', 'email', 'password']),
                'role' => User::ROLE_ADMINISTRATOR,
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
