<?php

namespace App\Actions\Privacy;

use App\Enums\AccountType;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Message;
use App\Models\Payment;
use App\Models\Property;
use App\Models\RentalApplication;
use App\Models\Tenancy;
use App\Models\User;

/**
 * Salinan data pribadi milik pengguna dalam format JSON yang dapat dibaca mesin (UU PDP Pasal 7 & 13: hak akses
 * dan memperoleh data). Hanya data tentang pengguna itu sendiri: data penghuni milik pemilik kos tidak ikut,
 * karena itu data pribadi orang lain.
 */
class ExportPersonalData
{
    /** @return array<string, mixed> */
    public function handle(User $user): array
    {
        $data = [
            'dibuat_pada' => now()->toIso8601String(),
            'keterangan' => 'Salinan data pribadi Anda di Seatap, sesuai UU No. 27/2022 tentang Pelindungan Data Pribadi.',
            'akun' => [
                'nama' => $user->name,
                'jenis_akun' => $user->account_type->label(),
                'email' => $user->email,
                'nomor_whatsapp' => $user->phone,
                'status' => $user->status,
                'terdaftar_sejak' => $user->created_at?->toIso8601String(),
                'terakhir_masuk' => $user->last_login_at?->toIso8601String(),
                'persetujuan' => [
                    'waktu' => $user->terms_accepted_at?->toIso8601String(),
                    'versi_syarat_ketentuan' => $user->terms_version,
                    'versi_kebijakan_privasi' => $user->privacy_version,
                ],
            ],
        ];

        // Hanya pesan yang ditulis pengguna sendiri; pesan lawan bicara adalah data pribadi orang lain.
        $data['pesan_chat'] = Message::with('conversation.property')->where('sender_id', $user->id)->orderBy('id')->get()->map(fn (Message $m) => [
            'kos' => $m->conversation->property->name, 'isi' => $m->body, 'dikirim' => $m->created_at?->toIso8601String(),
        ])->all();

        if ($user->account_type === AccountType::Pemilik) {
            $profile = $user->ownerProfile;
            $data['profil_pemilik'] = [
                'nama_usaha' => $profile?->business_name,
                'status_akun_pembayaran' => $profile?->kyc_status,
                'kota' => $profile?->city,
                'perkiraan_jumlah_properti' => $profile?->expected_properties,
                'nomor_whatsapp_kontak' => $profile?->whatsapp_contact_phone,
            ];
            $data['properti'] = Property::where('owner_id', $user->id)->get()->map(fn (Property $p) => [
                'nama' => $p->name, 'status' => $p->status->value, 'alamat' => $p->address_line, 'kecamatan' => $p->district, 'kota' => $p->city,
                'dibuat' => $p->created_at?->toIso8601String(),
            ])->all();

            return $data;
        }

        $profile = $user->tenantProfile;
        $data['profil_penyewa'] = [
            'jenis_kelamin' => $profile?->gender?->label(),
            'tanggal_lahir' => $profile?->birth_date,
            'pekerjaan' => $profile?->occupation?->label(),
            'kampus_kantor' => $profile?->institution,
            'kontak_darurat' => ['nama' => $profile?->emergency_contact_name, 'nomor' => $profile?->emergency_contact_phone, 'hubungan' => $profile?->emergency_contact_relation],
        ];
        $data['preferensi_pencarian'] = $profile?->preferences;
        $data['favorit'] = $user->favorites()->pluck('name')->all();
        $data['pengajuan_sewa'] = RentalApplication::with(['property', 'roomType'])->where('applicant_id', $user->id)->get()->map(fn (RentalApplication $a) => [
            'nomor' => $a->number, 'kos' => $a->property->name, 'tipe_kamar' => $a->roomType?->name, 'mulai' => $a->move_in_date->toDateString(),
            'status' => $a->status->label(), 'pesan' => $a->message, 'diajukan' => $a->created_at?->toIso8601String(),
        ])->all();
        $data['penghunian'] = Tenancy::with(['property', 'room'])->where('tenant_id', $user->id)->get()->map(fn (Tenancy $t) => [
            'kos' => $t->property->name, 'kamar' => $t->room->number, 'mulai' => $t->start_date->toDateString(), 'berakhir' => $t->end_date?->toDateString(),
            'status' => $t->status->label(), 'tarif_per_bulan' => $t->rent_amount, 'deposit' => $t->deposit_amount,
        ])->all();
        $data['tagihan'] = Invoice::with('items')->where('tenant_id', $user->id)->orderBy('due_date')->get()->map(fn (Invoice $i) => [
            'nomor' => $i->number, 'periode' => $i->periodLabel(), 'jatuh_tempo' => $i->due_date->toDateString(), 'total' => $i->total_amount,
            'status' => $i->status->label(), 'lunas_pada' => $i->paid_at?->toIso8601String(),
            'rincian' => $i->items->map(fn ($item) => ['deskripsi' => $item->description, 'nominal' => $item->amount])->all(),
        ])->all();
        $data['pembayaran'] = Payment::whereHas('invoice', fn ($q) => $q->where('tenant_id', $user->id))->where('status', 'berhasil')->get()->map(fn (Payment $p) => [
            'nominal' => $p->amount, 'metode' => $p->method, 'cara' => $p->channel, 'dibayar' => $p->paid_at?->toIso8601String(),
        ])->all();
        $data['keluhan'] = Complaint::with(['updates', 'room'])->where('tenant_id', $user->id)->get()->map(fn (Complaint $c) => [
            'nomor' => $c->number, 'kamar' => $c->room->number, 'judul' => $c->title, 'deskripsi' => $c->description, 'status' => $c->status->label(),
            'dibuat' => $c->created_at?->toIso8601String(),
            'linimasa' => $c->updates->map(fn ($u) => ['waktu' => $u->created_at?->toIso8601String(), 'status' => $u->to_status?->label(), 'pesan' => $u->message])->all(),
        ])->all();

        return $data;
    }
}
