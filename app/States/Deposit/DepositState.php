<?php

namespace App\States\Deposit;

use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class DepositState extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Pending::class)
            ->allowTransition(Pending::class, UnderReview::class)
            ->allowTransition(UnderReview::class, Confirmed::class)
            ->allowTransition(UnderReview::class, Rejected::class);
    }
}
