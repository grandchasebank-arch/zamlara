<?php

namespace App\Filament\Resources\AccountCloseRequests\Pages;

use App\Filament\Resources\AccountCloseRequests\AccountCloseRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListAccountCloseRequests extends ListRecords
{
    protected static string $resource = AccountCloseRequestResource::class;
}
