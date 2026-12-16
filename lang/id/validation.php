<?php

return [
    'required' => ':attribute wajib diisi.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'max' => ['string' => ':attribute maksimal :max karakter.', 'numeric' => ':attribute maksimal :max.', 'array' => ':attribute maksimal :max item.', 'file' => ':attribute maksimal :max KB.'],
    'min' => ['string' => ':attribute minimal :min karakter.', 'numeric' => ':attribute minimal :min.', 'array' => ':attribute minimal :min item.'],
    'unique' => ':attribute sudah dipakai.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'in' => ':attribute yang dipilih tidak valid.',
    'integer' => ':attribute harus berupa angka bulat.',
    'string' => ':attribute harus berupa teks.',
    'date' => ':attribute bukan tanggal yang valid.',
    'before_or_equal' => ':attribute tidak boleh melebihi hari ini.',
    'array' => ':attribute harus berupa daftar.',
    'file' => ':attribute harus berupa file.',
    'mimes' => ':attribute harus berupa file bertipe: :values.',
    'regex' => 'Format :attribute tidak valid.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Password saat ini salah.',
    'different' => ':attribute harus berbeda dari :other.',
    'password' => [
        'letters' => ':attribute harus mengandung minimal satu huruf.',
        'numbers' => ':attribute harus mengandung minimal satu angka.',
        'mixed' => ':attribute harus mengandung huruf besar dan kecil.',
        'symbols' => ':attribute harus mengandung minimal satu simbol.',
        'uncompromised' => ':attribute pernah bocor di internet. Pilih password lain.',
    ],
    'attributes' => [
        'name' => 'Nama', 'email' => 'Email', 'password' => 'Password baru',
        'current_password' => 'Password saat ini', 'region_id' => 'Wilayah', 'role' => 'Peran',
        'category_id' => 'Kategori', 'sort_order' => 'Urutan tampil',
    ],
];
