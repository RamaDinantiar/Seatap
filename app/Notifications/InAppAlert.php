<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Notifikasi di aplikasi (ikon lonceng). Disimpan di tabel `notifications` (PRD 7.13 kolom "Di aplikasi"). */
class InAppAlert extends Notification
{
    public function __construct(
        public string $kind,
        public string $title,
        public string $body,
        public string $url,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{kind: string, title: string, body: string, url: string} */
    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }
}
