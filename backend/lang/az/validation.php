<?php

// Azerbaijani messages for the validation rules used in the admin panel; other rules fall back to English.
return [
    'accepted' => ':attribute təsdiqlənməlidir.',
    'between' => [
        'numeric' => ':attribute :min ilə :max arasında olmalıdır.',
    ],
    'boolean' => ':attribute yalnız bəli və ya xeyr ola bilər.',
    'decimal' => ':attribute ən çox :decimal onluq rəqəmli olmalıdır.',
    'email' => ':attribute düzgün email ünvanı olmalıdır.',
    'enum' => 'Seçilmiş :attribute yanlışdır.',
    'exists' => 'Seçilmiş :attribute mövcud deyil.',
    'gt' => [
        'numeric' => ':attribute :value-dən böyük olmalıdır.',
    ],
    'gte' => [
        'numeric' => ':attribute :value-dən kiçik olmamalıdır.',
    ],
    'in' => 'Seçilmiş :attribute yanlışdır.',
    'integer' => ':attribute tam ədəd olmalıdır.',
    'max' => [
        'numeric' => ':attribute :max-dan böyük olmamalıdır.',
        'string' => ':attribute :max simvoldan uzun olmamalıdır.',
    ],
    'min' => [
        'numeric' => ':attribute ən azı :min olmalıdır.',
        'string' => ':attribute ən azı :min simvol olmalıdır.',
    ],
    'numeric' => ':attribute rəqəm olmalıdır.',
    'confirmed' => ':attribute təkrarı uyğun gəlmir.',
    'digits' => ':attribute :digits rəqəmdən ibarət olmalıdır.',
    'password' => [
        'letters' => ':attribute ən azı bir hərf olmalıdır.',
        'numbers' => ':attribute ən azı bir rəqəm olmalıdır.',
    ],
    'prohibited' => ':attribute göndərilməməlidir.',
    'required_with' => ':values daxil edildikdə :attribute da daxil edilməlidir.',
    'regex' => ':attribute formatı yanlışdır.',
    'required' => ':attribute mütləq doldurulmalıdır.',
    'string' => ':attribute mətn olmalıdır.',
    'unique' => 'Bu :attribute artıq mövcuddur.',

    // Field names of the public API (/api/v1); admin forms name their own (prefixed) fields.
    'attributes' => [
        'name' => 'Ad',
        'company' => 'Şirkət',
        'phone' => 'Telefon',
        'monthly_volume' => 'Aylıq çatdırılma sayı',
        'city_id' => 'Şəhər',
        'vehicle' => 'Nəqliyyat növü',
        'adult' => '18 yaş təsdiqi',
        'consent' => 'Şəxsi məlumatların emalına razılıq',
        'code' => 'Kod',
        'type' => 'Hesab növü',
        'email' => 'Email',
        'password' => 'Şifrə',
        'current_password' => 'Cari şifrə',
        'label' => 'Ünvanın adı',
        'address' => 'Ünvan',
        'latitude' => 'En dairəsi',
        'longitude' => 'Uzunluq dairəsi',
        'entrance' => 'Giriş',
        'floor' => 'Mərtəbə',
        'apartment' => 'Mənzil',
        'contact_name' => 'Əlaqə şəxsi',
        'contact_phone' => 'Əlaqə telefonu',
        'note' => 'Qeyd',
    ],
];
