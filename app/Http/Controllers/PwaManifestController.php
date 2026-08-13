<?php

namespace App\Http\Controllers;

use App\Support\PwaManifest;
use Illuminate\Http\JsonResponse;

class PwaManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        abort_unless(config('pwa.enabled', true), 404);

        return response()->json(PwaManifest::toArray(), 200, [
            'Content-Type' => 'application/manifest+json',
        ]);
    }
}
