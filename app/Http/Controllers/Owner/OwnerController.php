<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

abstract class OwnerController extends Controller
{
    /** Pemilik hanya mengakses data dengan owner_id miliknya (PRD aturan bisnis 9). */
    protected function ensureOwn(Model $model, string $column = 'owner_id'): void
    {
        abort_unless($model->getAttribute($column) === auth()->id(), 404);
    }

    /** ID properti dari filter "Semua properti / satu properti" (PRD OWN-DASH-01 KP4). */
    protected function selectedPropertyId(Request $request): ?string
    {
        $id = $request->string('properti')->toString();

        return $id && Property::where('owner_id', auth()->id())->whereKey($id)->exists() ? $id : null;
    }

    /** @return list<array{id: string, name: string}> */
    protected function propertyOptions(): array
    {
        return array_values(Property::where('owner_id', auth()->id())->orderBy('name')->get(['id', 'name'])
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->all());
    }
}
