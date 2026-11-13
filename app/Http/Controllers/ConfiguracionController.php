<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfiguracionRequest;
use App\Models\Configuracion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ConfiguracionController extends Controller
{
    public function edit(): View
    {
        return view('configuracion.edit', [
            'configuracion' => Configuracion::query()->firstOrCreate(['id' => 1]),
        ]);
    }

    public function update(ConfiguracionRequest $request): RedirectResponse
    {
        $settings = Configuracion::query()->firstOrCreate(['id' => 1]);
        $attributes = $request->safe()->only(['company_name', 'address', 'phone', 'currency']);

        if ($settings->opening_balance_set_at === null) {
            $attributes['opening_balance'] = $request->validated('opening_balance');
            $attributes['opening_balance_set_at'] = now();
        }

        if ($request->hasFile('logo')) {
            $attributes['logo_path'] = $request->file('logo')->storePublicly('logos', 'public');
        }

        $settings->update($attributes);

        return redirect()->route('configuracion.edit')->with('status', 'Configuración guardada correctamente.');
    }
}
