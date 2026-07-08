<?php

namespace App\Filament\Support;

use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

class ReferentialDeleteAction
{
    public static function make(string $entityLabel): DeleteAction
    {
        return DeleteAction::make()
            ->using(function (Model $record) use ($entityLabel): bool {
                try {
                    return (bool) $record->delete();
                } catch (QueryException $exception) {
                    if (self::isForeignKeyViolation($exception)) {
                        Notification::make()
                            ->danger()
                            ->title("Cannot delete — members are still assigned to this {$entityLabel}")
                            ->send();

                        return false;
                    }

                    throw $exception;
                }
            });
    }

    public static function isForeignKeyViolation(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return $exception->getCode() === '23000'
            || str_contains($message, 'foreign key constraint')
            || str_contains($message, 'integrity constraint violation');
    }
}
