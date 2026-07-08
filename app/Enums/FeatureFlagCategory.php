<?php

namespace App\Enums;

enum FeatureFlagCategory: string
{
    case Payment = 'PAYMENT';
    case Dashboard = 'DASHBOARD';
    case Admin = 'ADMIN';
}
