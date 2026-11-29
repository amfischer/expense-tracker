<?php

namespace App\Enums;

use ArchTech\Enums\InvokableCases;
use ArchTech\Enums\Names;
use ArchTech\Enums\Options;
use ArchTech\Enums\Values;

enum PaymentMethod: string
{
    use InvokableCases, Names, Options, Values;

    case NONE = 'none';
    case WELLS_FARGO_VISA = 'wells-fargo-visa';
    case WELLS_FARGO_CHECKING = 'wells-fargo-checking';
    case DISCOVER_CARD = 'discover-card';
    case CHARLES_SCHWAB_CHECKING = 'charles-schwab-checking';
    case BCP_TRANSFER = 'bcp-transfer';
    case BCP_YAPE = 'bcp-yape';
    case BCP_VISA_CLASICA = 'bcp-visa-clasica';
    case BCP_VISA_ORO = 'bcp-visa-oro';
    case READY_CARD = 'ready-card';

    // extra helper to allow for greater customization of displayed values, without disclosing the name/value data directly
    public function label(): string
    {
        return match ($this) {
            self::NONE                    => 'None',
            self::WELLS_FARGO_VISA        => 'Wells Fargo Visa',
            self::WELLS_FARGO_CHECKING    => 'Wells Fargo Checking',
            self::DISCOVER_CARD           => 'Discover Card',
            self::CHARLES_SCHWAB_CHECKING => 'Charles Schwab Checking',
            self::BCP_TRANSFER            => 'BCP Transfer',
            self::BCP_YAPE                => 'BCP Yape',
            self::BCP_VISA_CLASICA        => 'BCP Visa Clásica',
            self::BCP_VISA_ORO            => 'BCP Visa Oro',
            self::READY_CARD              => 'ReadyCARD ®',
        };
    }

    public static function HTMLSelectOptions(): array
    {
        $options = [];

        foreach (self::cases() as $paymentMethod) {
            $options[] = [
                'id'   => $paymentMethod->value,
                'name' => $paymentMethod->label(),
            ];
        }

        return $options;
    }
}
