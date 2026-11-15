<?php

/*
| Terjemahan pesan validasi yang dipakai aplikasi. Kunci yang tidak ada di sini jatuh ke bahasa cadangan.
*/
return [
    'accepted' => ':attribute harus disetujui.',
    'confirmed' => 'Konfirmasi :attribute tidak sama.',
    'email' => ':Attribute belum valid. Contoh: nama@email.com.',
    'max' => [
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'min' => [
        'string' => ':Attribute minimal :min karakter.',
    ],
    'required' => ':Attribute wajib diisi.',

    // Aturan kata sandi (lihat AppServiceProvider::configureDefaults).
    'password' => [
        'letters' => ':Attribute harus berisi minimal satu huruf.',
        'mixed' => ':Attribute harus berisi huruf besar dan huruf kecil.',
        'numbers' => ':Attribute harus berisi minimal satu angka.',
        'symbols' => ':Attribute harus berisi minimal satu simbol, mis. ! @ # $ %.',
        'uncompromised' => ':Attribute ini pernah bocor di kebocoran data publik. Pilih kata sandi lain.',
    ],

    'attributes' => [
        'password' => 'kata sandi',
        'contact' => 'email atau nomor WhatsApp',
        'name' => 'nama lengkap',
    ],
];
