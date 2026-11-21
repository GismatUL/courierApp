<?php

namespace App\Modules\Clients\Enums;

/** What an SMS code proves: a website sign-in (also sign-up), or the phone of a courier application. */
enum OtpPurpose: string
{
    case Login = 'login';
    case CourierApplication = 'courier_application';
}
