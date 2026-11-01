<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Media\ComplaintPhotos;
use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Notifications\OwnerAlerts;
use App\Support\DocumentNumber;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ComplaintController extends TenantController
{
    public function index(): Response
    {
        return Inertia::render('tenant/complaints', [
            'complaints' => Complaint::with('room')->where('tenant_id', auth()->id())->latest()->get()->map(fn ($c) => Present::complaint($c)),
            'canCreate' => (bool) $this->currentTenancy(),
        ]);
    }

    public function create(): Response|RedirectResponse
    {
        if (! $this->currentTenancy()) {
            return redirect()->route('tenant.complaints.index');
        }

        return Inertia::render('tenant/complaint-create', ['categories' => ComplaintCategory::options()]);
    }

    public function store(Request $request, ComplaintPhotos $photos, OwnerAlerts $alerts): RedirectResponse
    {
        $tenancy = $this->currentTenancy() ?? abort(403);

        $data = $request->validate([
            'category' => ['required', Rule::enum(ComplaintCategory::class)],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:2000'],
            ...ComplaintPhotos::rules(),
        ], ComplaintPhotos::messages(), ['category' => 'kategori', 'title' => 'judul', 'description' => 'deskripsi']);
        unset($data['photos']);

        // Keluhan otomatis terhubung ke kamar & penghunian aktif (PRD CMP-01 KP2).
        $complaint = Complaint::create([
            ...$data,
            'number' => DocumentNumber::next('KLH', 'complaints'),
            'owner_id' => $tenancy->owner_id,
            'property_id' => $tenancy->property_id,
            'room_id' => $tenancy->room_id,
            'tenancy_id' => $tenancy->id,
            'tenant_id' => auth()->id(),
            'status' => ComplaintStatus::Menunggu,
        ]);
        $complaint->updates()->create(['author_id' => auth()->id(), 'to_status' => ComplaintStatus::Menunggu]);
        $photos->store($complaint, $request->file('photos', []));
        $alerts->newComplaint($complaint);

        return redirect()->route('tenant.complaints.show', $complaint)
            ->with('toast', ['type' => 'success', 'message' => 'Keluhan terkirim. Pemilik kos akan segera menanggapi.']);
    }

    public function show(Complaint $complaint): Response
    {
        $this->ensureOwn($complaint);
        $complaint->load(['room', 'property', 'updates.author', 'photos']);

        return Inertia::render('tenant/complaint-show', ['complaint' => Present::complaint($complaint)]);
    }

    public function cancel(Complaint $complaint): RedirectResponse
    {
        $this->ensureOwn($complaint);
        abort_unless($complaint->status === ComplaintStatus::Menunggu, 422);

        $complaint->update(['status' => ComplaintStatus::Dibatalkan, 'cancelled_at' => now()]);
        $complaint->updates()->create(['author_id' => auth()->id(), 'from_status' => ComplaintStatus::Menunggu, 'to_status' => ComplaintStatus::Dibatalkan]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Keluhan dibatalkan.']);
    }
}
