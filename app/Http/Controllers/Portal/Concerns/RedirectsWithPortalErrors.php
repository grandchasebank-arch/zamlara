<?php

namespace App\Http\Controllers\Portal\Concerns;

use App\Exceptions\ApiDomainException;
use Illuminate\Http\RedirectResponse;

trait RedirectsWithPortalErrors
{
    protected function backWithDomainError(ApiDomainException $exception): RedirectResponse
    {
        return back()->withErrors(['portal' => $exception->getMessage()]);
    }
}
