<?php

// Pesan validasi Bahasa Indonesia (hanya aturan yang dipakai aplikasi; sisanya fallback ke en).
return [
    'alpha_dash' => ':Attribute hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
    'array' => ':Attribute harus berupa daftar.',
    'boolean' => ':Attribute harus bernilai ya atau tidak.',
    'different' => ':Attribute harus berbeda dengan :other.',
    'distinct' => ':Attribute tidak boleh duplikat.',
    'email' => ':Attribute harus alamat email yang valid.',
    'enum' => ':Attribute yang dipilih tidak valid.',
    'exists' => ':Attribute yang dipilih tidak valid.',
    'file' => ':Attribute harus berupa file.',
    'gt' => ['numeric' => ':Attribute harus lebih besar dari :value.'],
    'gte' => ['numeric' => ':Attribute harus lebih besar atau sama dengan :value.'],
    'image' => ':Attribute harus berupa gambar.',
    'in' => ':Attribute yang dipilih tidak valid.',
    'integer' => ':Attribute harus bilangan bulat.',
    'max' => [
        'file' => ':Attribute maksimal :max kilobyte.',
        'numeric' => ':Attribute maksimal :max.',
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'mimes' => ':Attribute harus berformat: :values.',
    'min' => [
        'array' => ':Attribute minimal :min item.',
        'numeric' => ':Attribute minimal :min.',
        'string' => ':Attribute minimal :min karakter.',
    ],
    'not_in' => ':Attribute yang dipilih tidak valid.',
    'numeric' => ':Attribute harus berupa angka.',
    'password' => ['min' => ':Attribute minimal :min karakter.'],
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah dipakai.',
    'attributes' => [
        'name' => 'nama',
        'code' => 'kode',
        'email' => 'email',
        'password' => 'password',
        'phone' => 'telepon',
        'address' => 'alamat',
    ],
];
