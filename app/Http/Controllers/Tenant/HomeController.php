<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\ApplicationStatus;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\RentalApplication;
use App\Queries\PropertySearch;
use App\Support\Present;
use App\Support\SearchPreferences;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends TenantController
{
    public function index(PropertySearch $search): Response
    {
        $user = auth()->user();
        $tenancy = $this->currentTenancy();

        $applications = RentalApplication::with(['property', 'roomType', 'room', 'firstInvoice'])
            ->where('applicant_id', $user->id)
            ->whereIn('status', [ApplicationStatus::Diajukan, ApplicationStatus::Disetujui])
            ->latest()->get()
            ->map(fn ($a) => ApplicationController::present($a));

        $favorites = $user->favorites()->with(['photos', 'facilities', 'roomTypes.facilities'])->get()
            ->map(fn ($p) => Present::propertyCard($p, null, [$p->id]));

        if (! $tenancy) {
            $prefs = $user->tenantProfile?->preferences;
            $filters = SearchPreferences::toFilters($prefs);
            $favoriteIds = $user->favorites()->pluck('properties.id')->all();

            return Inertia::render('tenant/seeker-home', [
                'applications' => $applications,
                'favorites' => $favorites,
                // Kos yang cocok dengan preferensi (lokasi tujuan, anggaran, tipe, fasilitas) dari pendaftaran atau Profil.
                'preferences' => $prefs ? ['summary' => SearchPreferences::summary($prefs), 'search_url' => '/akun/cari?'.http_build_query($filters)] : null,
                'recommended' => $prefs
                    ? $search->run($filters)['results']->take(4)->map(fn ($r) => Present::propertyCard($r['property'], $r['distance'], $favoriteIds))->values()
                    : [],
            ]);
        }

        $tenancy->load(['room.roomType', 'property.owner']);

        $active = Invoice::with(['items', 'room', 'property'])->where('tenant_id', $user->id)->unpaid()
            ->orderBy('due_date')->first();

        $recent = Invoice::where('tenancy_id', $tenancy->id)->where('type', 'sewa')->orderByDesc('period_start')->limit(3)->get()
            ->map(fn ($i) => [
                'period' => $i->period_start?->translatedFormat('M Y'),
                'status' => Present::status($i->status),
                'late' => $i->isOverdue() || ($i->paid_at && $i->paid_at->startOfDay()->gt($i->due_date)),
            ])->reverse()->values();

        $complaint = Complaint::where('tenant_id', $user->id)->latest()->first();

        return Inertia::render('tenant/home', [
            'tenancy' => [
                ...Present::tenancy($tenancy),
                'property_name' => $tenancy->property->name,
                'owner' => Present::person($tenancy->property->owner),
            ],
            'activeInvoice' => $active ? Present::invoice($active) : null,
            'nextInvoiceDate' => $tenancy->next_period_start->subDays(7)->toDateString(),
            'recentPayments' => $recent,
            'latestComplaint' => $complaint ? Present::complaint($complaint) : null,
            'applications' => $applications,
        ]);
    }
}
