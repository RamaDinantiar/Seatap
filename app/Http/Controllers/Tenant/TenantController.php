<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenancy;
use Illuminate\Database\Eloquent\Model;

abstract class TenantController extends Controller
{
    /** Penghuni hanya mengakses data dengan tenant_id miliknya (TRD 5.2). */
    protected function ensureOwn(Model $model, string $column = 'tenant_id'): void
    {
        abort_unless($model->getAttribute($column) === auth()->id(), 404);
    }

    protected function currentTenancy(): ?Tenancy
    {
        return auth()->user()->currentTenancy();
    }
}
