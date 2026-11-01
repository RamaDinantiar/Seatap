<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Media\ComplaintPhotos;
use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ComplaintController extends OwnerController
{
    public function index(Request $request): Response
    {
        $propertyId = $this->selectedPropertyId($request);

        $complaints = Complaint::with(['room', 'property', 'tenant', 'updates.author', 'photos'])
            ->where('owner_id', auth()->id())
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->where(fn ($q) => $q->where('status', '!=', 'selesai')->orWhere('resolved_at', '>=', now()->subDays(30)))
            ->where('status', '!=', 'dibatalkan')
            ->latest()->get();

        return Inertia::render('owner/complaints', [
            'filters' => ['properti' => $propertyId],
            'properties' => $this->propertyOptions(),
            'complaints' => $complaints->map(fn ($c) => Present::complaint($c)),
        ]);
    }

    /** Menunggu → Diproses → Selesai, dengan tanggapan (PRD CMP-02). */
    public function updateStatus(Request $request, Complaint $complaint, ComplaintPhotos $photos): RedirectResponse
    {
        $this->ensureOwn($complaint);
        $data = $request->validate([
            'status' => ['nullable', Rule::in([ComplaintStatus::Diproses->value, ComplaintStatus::Selesai->value])],
            'message' => ['nullable', 'string', 'max:1000', 'required_without_all:status,photos'],
            ...ComplaintPhotos::rules(),
        ], ['message.required_without_all' => 'Tulis tanggapan, lampirkan foto, atau pilih status baru.', ...ComplaintPhotos::messages()]);

        $from = $complaint->status;
        $to = isset($data['status']) ? ComplaintStatus::from($data['status']) : null;

        if ($to && $to !== $from) {
            $complaint->update([
                'status' => $to,
                'first_response_at' => $complaint->first_response_at ?? now(),
                'resolved_at' => $to === ComplaintStatus::Selesai ? now() : null,
            ]);
        } else {
            $to = null;
            $complaint->update(['first_response_at' => $complaint->first_response_at ?? now()]);
        }

        $update = $complaint->updates()->create([
            'author_id' => auth()->id(),
            'from_status' => $to ? $from : null,
            'to_status' => $to,
            'message' => $data['message'] ?? null,
        ]);
        $photos->store($complaint, $request->file('photos', []), $update);

        return back()->with('toast', ['type' => 'success', 'message' => 'Tanggapan terkirim ke penghuni.']);
    }
}
