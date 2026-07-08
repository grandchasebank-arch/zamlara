<?php

namespace App\Http\Controllers;

use App\Models\Settings;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class SettingsController extends Controller
{
    public function public(): JsonResponse
    {
        return ApiResponse::success(Settings::current()->toPublicArray());
    }
}
