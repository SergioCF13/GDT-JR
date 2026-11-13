<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

abstract class CatalogController extends Controller
{
    protected string $modelClass;

    protected string $catalogName;

    protected string $routeName;

    protected string $primaryLabel;

    protected string $inactiveAttribute = 'is_active';

    protected mixed $inactiveValue = false;

    /**
     * @var array<string, array{label: string, type?: string, required?: bool, options?: array<string, string>, searchable?: bool}>
     */
    protected array $fields = [];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $model = $this->modelClass;

        $records = $model::query()
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search) {
                foreach ($this->fields as $column => $field) {
                    if ($field['searchable'] ?? true) {
                        $query->orWhere($column, 'like', '%'.$search.'%');
                    }
                }
            }))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('catalogs.index', [
            'catalogName' => $this->catalogName,
            'routeName' => $this->routeName,
            'primaryLabel' => $this->primaryLabel,
            'fields' => $this->fields,
            'records' => $records,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return $this->formView(new ($this->modelClass), 'Crear '.$this->catalogName);
    }

    public function edit(string $id): View
    {
        $model = $this->modelClass;

        return $this->formView($model::query()->findOrFail($id), 'Editar '.$this->catalogName);
    }

    protected function saveRecord(array $attributes, ?string $id = null): RedirectResponse
    {
        $model = $this->modelClass;

        if ($id === null) {
            $attributes['created_by'] = Auth::id();
            $model::query()->create($attributes);
        } else {
            $model::query()->findOrFail($id)->update($attributes);
        }

        return redirect()->route($this->routeName.'.index')
            ->with('status', $id === null ? 'Registro creado correctamente.' : 'Registro actualizado correctamente.');
    }

    protected function deactivateRecord(string $id): RedirectResponse
    {
        $model = $this->modelClass;
        $record = $model::query()->findOrFail($id);
        $record->forceFill([$this->inactiveAttribute => $this->inactiveValue])->save();

        return redirect()->route($this->routeName.'.index')
            ->with('status', 'Registro desactivado; se conserva el historial.');
    }

    private function formView(Model $record, string $heading): View
    {
        return view('catalogs.form', [
            'catalogName' => $this->catalogName,
            'routeName' => $this->routeName,
            'fields' => $this->fields,
            'record' => $record,
            'heading' => $heading,
        ]);
    }
}
