<?php

namespace App\Support;

use App\Models\ChatBlock;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Bentuk data chat untuk halaman pesan penyewa dan pemilik. */
class Chat
{
    /** @return array<string, int> jumlah pesan belum dibaca per id percakapan milik `$viewer` */
    public static function unreadByConversation(User $viewer): array
    {
        $owner = $viewer->isOwner();
        $mine = $owner ? 'owner_id' : 'tenant_id';
        $read = $owner ? 'owner_last_read_at' : 'tenant_last_read_at';

        return Message::query()
            ->join('conversations', 'conversations.id', '=', 'messages.conversation_id')
            ->where("conversations.{$mine}", $viewer->id)
            ->where('messages.sender_id', '!=', $viewer->id)
            ->where(fn ($q) => $q->whereNull("conversations.{$read}")->orWhereColumn('messages.created_at', '>', "conversations.{$read}"))
            ->groupBy('messages.conversation_id')
            ->select('messages.conversation_id', DB::raw('count(*) as c'))
            ->pluck('c', 'conversation_id')->map(fn ($n) => (int) $n)->all();
    }

    public static function unreadTotal(User $viewer): int
    {
        return array_sum(self::unreadByConversation($viewer));
    }

    /** @return array<int, array<string, mixed>> */
    public static function list(User $viewer): array
    {
        $col = $viewer->isOwner() ? 'owner_id' : 'tenant_id';
        $unread = self::unreadByConversation($viewer);
        $blocked = $viewer->isOwner() ? ChatBlock::where('owner_id', $viewer->id)->pluck('blocked_user_id')->flip() : collect();

        return Conversation::with(['property:id,name,slug', 'tenant:id,name', 'owner:id,name', 'latestMessage'])
            ->where($col, $viewer->id)->whereNotNull('last_message_at')
            ->orderByDesc('last_message_at')->limit(100)->get()
            ->map(fn (Conversation $c) => [
                'id' => $c->id,
                'property' => $c->property->name,
                'property_slug' => $c->property->slug,
                'with' => self::counterpart($c, $viewer),
                'last' => $c->latestMessage ? [
                    'body' => Str::limit($c->latestMessage->body, 80),
                    'mine' => $c->latestMessage->sender_id === $viewer->id,
                    'at' => $c->latestMessage->created_at->toIso8601String(),
                ] : null,
                'unread' => $unread[$c->id] ?? 0,
                'blocked' => $blocked->has($c->tenant_id),
            ])->values()->all();
    }

    /** @return array<string, mixed> */
    public static function thread(Conversation $conversation, User $viewer): array
    {
        $conversation->loadMissing(['property:id,name,slug', 'tenant:id,name', 'owner:id,name']);

        // 200 pesan terbaru, ditampilkan dari yang terlama.
        $messages = $conversation->messages()->latest('id')->limit(200)->get()->reverse()->values();
        $reported = $viewer->isOwner()
            ? MessageReport::where('reporter_id', $viewer->id)->whereIn('message_id', $messages->pluck('id'))->pluck('message_id')->flip()
            : collect();

        return [
            'id' => $conversation->id,
            'property' => $conversation->property->name,
            'property_slug' => $conversation->property->slug,
            'with' => self::counterpart($conversation, $viewer),
            // Pemilik memblokir penyewa: percakapan tertutup untuk kedua pihak.
            'blocked' => $conversation->isBlocked(),
            'messages' => $messages->map(fn (Message $m) => [
                'id' => $m->id,
                'mine' => $m->sender_id === $viewer->id,
                'body' => $m->body,
                'at' => $m->created_at->toIso8601String(),
                'reported' => $reported->has($m->id),
            ])->all(),
        ];
    }

    /** Pemilik melihat nama penyewa; penyewa hanya melihat nama depan pemilik (seperti di halaman kos). */
    private static function counterpart(Conversation $c, User $viewer): string
    {
        return $viewer->isOwner() ? $c->tenant->name : 'Pemilik '.$c->owner->firstName();
    }
}
