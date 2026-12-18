<?php

namespace App\Enums;

enum AksiAudit: string
{
    case Create = 'CREATE';
    case Update = 'UPDATE';
    case Delete = 'DELETE';
    case Login = 'LOGIN';
    case LoginGagal = 'LOGIN_GAGAL';
    case Logout = 'LOGOUT';
}
