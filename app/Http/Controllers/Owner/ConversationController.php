<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Chat\SendMessage;
use App\Models\ChatBlock;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReport;
use App\Support\Chat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Pesan dari calon penghuni dan penghuni. Pemilik hanya membalas; percakapan dimulai oleh penyewa. */
class ConversationController extends OwnerController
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

    public function reply(Request $request, Conversation $conversation, SendMessage $send): RedirectResponse
    {
        $this->ensureOwn($conversation);
        $data = $request->validate(['body' => ['required', 'string', 'max:'.Message::MAX_LENGTH]], ['body.required' => 'Tulis balasan terlebih dahulu.']);

        $send->handle($conversation, $request->user(), $data['body']);

        return back();
    }

    /** Tolak pesan baru dari penyewa ini. Pengajuan sewanya tidak berubah. */
    public function block(Conversation $conversation): RedirectResponse
    {
        $this->ensureOwn($conversation);
        ChatBlock::firstOrCreate(['owner_id' => auth()->id(), 'blocked_user_id' => $conversation->tenant_id]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Penyewa diblokir. Ia tidak bisa mengirim pesan baru ke Anda.']);
    }

    public function unblock(Conversation $conversation): RedirectResponse
    {
        $this->ensureOwn($conversation);
        ChatBlock::where('owner_id', auth()->id())->where('blocked_user_id', $conversation->tenant_id)->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'Blokir dibuka. Percakapan bisa dilanjutkan.']);
    }

    /** Laporkan satu pesan penyewa ke tim Seatap. Cuplikan percakapan ikut disimpan sebagai bukti. */
    public function report(Request $request, Conversation $conversation): RedirectResponse
    {
        $this->ensureOwn($conversation);
        $data = $request->validate([
            'message_id' => ['required', 'string'],
            'reason' => ['required', Rule::in(array_keys(MessageReport::REASONS))],
            'note' => ['nullable', 'string', 'max:500'],
            'block' => ['boolean'],
        ], ['reason.required' => 'Pilih alasan laporan.', 'reason.in' => 'Pilih alasan laporan.']);

        // Hanya pesan dari penyewa di percakapan ini yang bisa dilaporkan.
        $message = $conversation->messages()->whereKey($data['message_id'])->where('sender_id', $conversation->tenant_id)->firstOrFail();

        if (MessageReport::where('reporter_id', auth()->id())->where('message_id', $message->id)->exists()) {
            throw ValidationException::withMessages(['message_id' => 'Pesan ini sudah Anda laporkan.']);
        }

        $context = $conversation->messages()->where('id', '<=', $message->id)->latest('id')->limit(6)->get()->reverse()
            ->map(fn (Message $m) => [
                'from' => $m->sender_id === $conversation->tenant_id ? 'penyewa' : 'pemilik',
                'body' => $m->body,
                'at' => $m->created_at->toIso8601String(),
            ])->values()->all();

        MessageReport::create([
            'reporter_id' => auth()->id(),
            'reported_user_id' => $conversation->tenant_id,
            'conversation_id' => $conversation->id,
            'message_id' => $message->id,
            'reason' => $data['reason'],
            'note' => $data['note'] ?? null,
            'context' => $context,
        ]);

        if ($request->boolean('block')) {
            ChatBlock::firstOrCreate(['owner_id' => auth()->id(), 'blocked_user_id' => $conversation->tenant_id]);
        }

        return back()->with('toast', ['type' => 'success', 'message' => 'Laporan terkirim ke tim Seatap. Terima kasih.'.($request->boolean('block') ? ' Penyewa juga diblokir.' : '')]);
    }

    private function render(?Conversation $conversation): Response
    {
        $user = auth()->user();
        $active = $conversation ? Chat::thread($conversation, $user) : null;
        $conversation?->markReadBy($user);

        return Inertia::render('owner/messages', [
            'conversations' => Chat::list($user),
            'active' => $active,
            'reportReasons' => MessageReport::REASONS,
        ]);
    }
}
