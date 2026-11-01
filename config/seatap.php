<?php

/*
| Identitas penyelenggara & dokumen legal (PP 80/2019 Pasal 13: pelaku usaha wajib mencantumkan identitas;
| UU PDP: kebijakan privasi). Isi lewat .env di server produksi.
*/
return [
    'company' => [
        // `?: null`: baris kosong di .env dibaca sebagai ""; di sini disamakan dengan "belum diisi".
        // Nama badan usaha sesuai akta (mis. "PT Seatap Teknologi Indonesia"). Kosong = belum diisi.
        'legal_name' => env('SEATAP_COMPANY_NAME') ?: null,
        'address' => env('SEATAP_COMPANY_ADDRESS') ?: null,
        'email' => env('SEATAP_SUPPORT_EMAIL') ?: null,
        // Nomor WhatsApp layanan pelanggan, format 62812…; kosong = tombol WhatsApp disembunyikan.
        'whatsapp' => env('SEATAP_SUPPORT_WHATSAPP') ?: null,
        // Nomor tanda daftar PSE Lingkup Privat dari Kominfo/Komdigi (Permenkominfo 5/2020).
        'pse_number' => env('SEATAP_PSE_NUMBER') ?: null,
    ],

    'legal' => [
        // Naikkan versi setiap kali isi dokumen berubah; persetujuan pengguna dicatat per versi.
        'terms_version' => '2026-11-01',
        'privacy_version' => '2026-11-01',
        // true setelah teks ditinjau konsultan hukum. Selama false, halaman menampilkan label "Draf".
        'reviewed' => (bool) env('SEATAP_LEGAL_REVIEWED', false),
    ],
];
