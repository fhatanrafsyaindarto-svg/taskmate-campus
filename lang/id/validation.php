<?php

/*
| Pesan validasi Bahasa Indonesia.
| Aturan yang tidak ada di sini otomatis memakai pesan bahasa Inggris (fallback).
*/

return [
    'boolean'          => 'Isian :attribute harus bernilai benar atau salah.',
    'confirmed'        => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Password saat ini salah.',
    'date'             => ':Attribute bukan tanggal yang valid.',
    'digits_between'   => ':Attribute harus berupa angka :min sampai :max digit.',
    'email'            => ':Attribute harus berupa alamat email yang valid.',
    'exists'           => ':Attribute yang dipilih tidak valid.',
    'in'               => ':Attribute yang dipilih tidak valid.',
    'integer'          => ':Attribute harus berupa angka bulat.',
    'lowercase'        => ':Attribute harus huruf kecil semua.',
    'required'         => ':Attribute wajib diisi.',
    'string'           => ':Attribute harus berupa teks.',
    'unique'           => ':Attribute sudah digunakan.',
    'between' => [
        'numeric' => ':Attribute harus di antara :min dan :max.',
        'string'  => ':Attribute harus di antara :min dan :max karakter.',
    ],
    'max' => [
        'numeric' => ':Attribute tidak boleh lebih dari :max.',
        'string'  => ':Attribute tidak boleh lebih dari :max karakter.',
    ],
    'min' => [
        'numeric' => ':Attribute minimal :min.',
        'string'  => ':Attribute minimal :min karakter.',
    ],
    'password' => [
        'letters'       => ':Attribute harus mengandung minimal satu huruf.',
        'mixed'         => ':Attribute harus mengandung huruf besar dan huruf kecil.',
        'numbers'       => ':Attribute harus mengandung minimal satu angka.',
        'symbols'       => ':Attribute harus mengandung minimal satu simbol.',
        'uncompromised' => ':Attribute ini pernah bocor di internet. Silakan gunakan yang lain.',
    ],

    // Nama field yang ramah dibaca
    'attributes' => [
        'name'                  => 'nama',
        'email'                 => 'email',
        'password'              => 'password',
        'password_confirmation' => 'konfirmasi password',
        'current_password'      => 'password saat ini',
        'nim'                   => 'NIM',
        'prodi'                 => 'program studi',
        'semester'              => 'semester',
    ],
];
