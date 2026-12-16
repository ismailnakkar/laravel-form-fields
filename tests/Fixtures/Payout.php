<?php

declare(strict_types=1);

namespace FormFields\Tests\Fixtures;

/** A backed enum labelled as an app's are, by `label()`. */
enum Payout: string
{
    case paypal = 'paypal';
    case crypto = 'crypto';

    public function label(): string
    {
        return match ($this) {
            self::paypal => 'PayPal',
            self::crypto => 'Crypto',
        };
    }
}
