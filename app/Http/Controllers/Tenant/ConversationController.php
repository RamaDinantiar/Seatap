<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Chat\SendMessage;
use App\Enums\PropertyStatus;
use App\Models\ChatBlock;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Property;
use App\Support\Chat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Pesan penyewa ke pemilik kos. Terpisah dari pengajuan sewa: chat hanya untuk bertanya. */
class ConversationController extends TenantController
{
    public function index(): Response
    {
        return $this->render(null);
    }

    public function show(Conversation $conversation): Response
    {
        $this->ensureOwn($conversation);

        return $this->render($conversation);
    }

    /** Mulai (atau lanjutkan) percakapan dengan pemilik dari halaman detail kos. */
    public function start(Request $request, SendMessage $send): RedirectResponse
    {
        $data = $request->validate([
            'property_id' => ['required', 'exists:properties,id'],
            'body' => ['required', 'string', 'max:'.Message::MAX_LENGTH],
        ], ['body.required' => 'Tulis pesan terlebih dahulu.', 'body.max' => 'Pesan terlalu panjang (maksimal '.Message::MAX_LENGTH.' karakter).']);

        $property = Property::whereKey($data['property_id'])->where('status', PropertyStatus::Aktif)->firstOrFail();

        if (ChatBlock::between($property->owner_id, $request->user()->id)) {
            throw ValidationException::withMessages(['body' => 'Pemilik kos ini tidak dapat menerima pesan dari akun Anda.']);
        }

        $conversation = Conversation::firstOrCreate(
            ['property_id' => $property->id, 'tenant_id' => auth()->id()],
            ['owner_id' => $property->owner_id],
        );
        $send->handle($conversation, $request->user(), $data['body']);

        return redirect()->route('tenant.messages.show', $conversation)->with('toast', ['type' => 'success', 'message' => 'Pesan terkirim ke pemilik kos.']);
    }

    public function reply(Request $request, Conversation $conversation, SendMessage $send): RedirectResponse
    {
        $this->ensureOwn($conversation);
        $data = $request->validate(['body' => ['required', 'string', 'max:'.Message::MAX_LENGTH]], ['body.required' => 'Tulis pesan terlebih dahulu.']);

        $send->handle($conversation, $request->user(), $data['body']);

        return back();
    }

    private function render(?Conversation $conversation): Response
    {
        $user = auth()->user();
        $active = $conversation ? Chat::thread($conversation, $user) : null;
        $conversation?->markReadBy($user);

        return Inertia::render('tenant/messages', [
            'conversations' => Chat::list($user),
            'active' => $active,
        ]);
    }
}
