<?php

namespace App\Notifications;

use App\Enums\ApplicationStatus;
use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Invoice;
use App\Models\Message;
use App\Models\RentalApplication;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Pemberitahuan untuk pemilik kos (PRD 7.13): WhatsApp (lewat antrean keluar) + notifikasi di aplikasi.
 * Setiap peristiwa punya kunci unik, jadi aman dipanggil ulang: pemilik tidak menerima pesan ganda.
 */
class OwnerAlerts
{
    /** Pengingat dikirim bila belum ditanggapi selama ini. */
    public const REMIND_AFTER_HOURS = 24;

    public function __construct(private WhatsAppOutbox $outbox) {}

    public function newApplication(RentalApplication $application): void
    {
        $application->loadMissing(['applicant', 'property', 'roomType', 'owner']);
        $deadline = $application->response_deadline_at->translatedFormat('j M, H.i');

        $this->send($application->owner, 'pengajuan', "Pengajuan sewa baru · {$application->property->name}",
            "{$application->applicant->name} mengajukan {$application->roomType->name}. Tanggapi sebelum {$deadline} WIB.",
            route('owner.applications.index'), 'pengajuan_baru',
            [$application->applicant->firstName(), $application->roomType->name, $application->property->name, $deadline],
            $application, "application:{$application->id}:new");
    }

    /**
     * Chat dari calon penghuni/penghuni. Satu pemberitahuan per "gelombang" pesan: selama pemilik belum membuka
     * percakapan, pesan berikutnya tidak memicu pemberitahuan lagi (kunci memakai waktu terakhir dibaca).
     */
    public function newMessage(Conversation $conversation, Message $message): void
    {
        $conversation->loadMissing(['tenant', 'property', 'owner']);
        $batch = $conversation->owner_last_read_at->timestamp ?? 0;

        $this->send($conversation->owner, 'pesan', "Pesan baru · {$conversation->property->name}",
            "{$conversation->tenant->name}: ".Str::limit($message->body, 80),
            route('owner.messages.show', $conversation), 'pesan_baru',
            [$conversation->tenant->firstName(), $conversation->property->name],
            $conversation, "conversation:{$conversation->id}:msg:{$batch}");
    }

    public function newComplaint(Complaint $complaint): void
    {
        $complaint->loadMissing(['room', 'property', 'owner']);

        $this->send($complaint->owner, 'keluhan', "Keluhan baru · Kamar {$complaint->room->number}",
            "{$complaint->title} ({$complaint->property->name}).",
            route('owner.complaints.index'), 'keluhan_baru',
            [$complaint->room->number, $complaint->property->name, $complaint->title],
            $complaint, "complaint:{$complaint->id}:new");
    }

    /** Hanya pembayaran online; lunas manual dicatat pemilik sendiri sehingga tidak perlu diberi tahu. */
    public function paymentReceived(Invoice $invoice): void
    {
        $invoice->loadMissing(['tenant', 'room', 'owner']);
        $amount = 'Rp'.number_format($invoice->total_amount, 0, ',', '.');

        $this->send($invoice->owner, 'pembayaran', "Pembayaran diterima · {$amount}",
            "{$invoice->tenant->name} (Kamar {$invoice->room->number}) melunasi {$invoice->number}.",
            route('owner.invoices.index', ['cari' => $invoice->number]), 'pembayaran_diterima',
            [$invoice->tenant->name, $invoice->number, $amount, $invoice->room->number],
            $invoice, "invoice:{$invoice->id}:paid-owner");
    }

    public function tenancyEnding(Tenancy $tenancy, int $days): void
    {
        $tenancy->loadMissing(['tenant', 'room', 'property', 'owner']);
        $date = $tenancy->end_date->translatedFormat('j M Y');

        $this->send($tenancy->owner, 'sewa', "Sewa berakhir {$days} hari lagi · Kamar {$tenancy->room->number}",
            "{$tenancy->tenant->name} di {$tenancy->property->name} selesai pada {$date}. Perpanjang atau siapkan kamar untuk penyewa baru.",
            route('owner.tenants.show', $tenancy), 'sewa_berakhir_pemilik',
            [$tenancy->tenant->name, $tenancy->room->number, $tenancy->property->name, $date],
            $tenancy, "tenancy:{$tenancy->id}:end-{$days}-owner");
    }

    /**
     * Pengingat untuk pengajuan dan keluhan yang belum ditanggapi ≥ 24 jam. Dijalankan tiap jam.
     *
     * @return int jumlah pengingat baru
     */
    public function remindUnanswered(): int
    {
        $sent = 0;
        $cutoff = now()->subHours(self::REMIND_AFTER_HOURS);

        RentalApplication::with(['applicant', 'property', 'owner'])
            ->where('status', ApplicationStatus::Diajukan)->where('created_at', '<=', $cutoff)->where('response_deadline_at', '>', now())
            ->each(function (RentalApplication $a) use (&$sent) {
                $left = (int) max(1, ceil(now()->diffInHours($a->response_deadline_at)));
                $sent += (int) $this->send($a->owner, 'pengajuan', "Pengajuan menunggu tanggapan · {$a->property->name}",
                    "Pengajuan {$a->applicant->name} kedaluwarsa otomatis dalam {$left} jam bila tidak ditanggapi.",
                    route('owner.applications.index'), 'pengajuan_belum_ditanggapi',
                    [$a->applicant->firstName(), $a->property->name, $left],
                    $a, "application:{$a->id}:remind");
            });

        Complaint::with(['room', 'property', 'owner'])
            ->where('status', ComplaintStatus::Menunggu)->whereNull('first_response_at')->where('created_at', '<=', $cutoff)
            ->each(function (Complaint $c) use (&$sent) {
                $sent += (int) $this->send($c->owner, 'keluhan', "Keluhan belum ditanggapi · Kamar {$c->room->number}",
                    "\"{$c->title}\" menunggu sejak {$c->created_at->translatedFormat('j M, H.i')}. Beri tanggapan agar penghuni tahu kapan ditangani.",
                    route('owner.complaints.index'), 'keluhan_belum_ditanggapi',
                    [$c->room->number, $c->property->name, $c->title],
                    $c, "complaint:{$c->id}:remind");
            });

        return $sent;
    }

    /** @param  list<string|int>  $params */
    private function send(User $owner, string $kind, string $title, string $body, string $url, string $template, array $params, Model $related, string $dedupeKey): bool
    {
        // Antrean WhatsApp menolak kunci yang sama; itu juga penanda bahwa notifikasi di aplikasi sudah dibuat.
        if (! $this->outbox->queue($owner, $template, $params, $related, $dedupeKey)) {
            return false;
        }

        $owner->notify(new InAppAlert($kind, $title, $body, $url));

        return true;
    }
}
