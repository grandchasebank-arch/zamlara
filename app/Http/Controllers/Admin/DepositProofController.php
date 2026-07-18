<?php

namespace App\Http\Controllers\Admin;

use App\Models\Deposit;
use App\Support\DepositProofStorage;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DepositProofController
{
    public function show(Deposit $deposit): StreamedResponse
    {
        $disk = Storage::disk(DepositProofStorage::disk());

        abort_unless(filled($deposit->proof_path) && $disk->exists($deposit->proof_path), 404);

        return $disk->response(
            $deposit->proof_path,
            basename($deposit->proof_path),
            [
                'Content-Disposition' => 'inline; filename="'.basename($deposit->proof_path).'"',
            ],
        );
    }
}
