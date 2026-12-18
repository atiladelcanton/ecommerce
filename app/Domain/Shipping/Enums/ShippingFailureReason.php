<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Enums;

enum ShippingFailureReason: string
{
    case InsufficientBalance = 'insufficient_balance';
    case Authentication = 'authentication';
    case Forbidden = 'forbidden';
    case InvalidData = 'invalid_data';
    case ProviderRejected = 'provider_rejected';
    case ProviderUnavailable = 'provider_unavailable';
    case InvalidResponse = 'invalid_response';
    case Unknown = 'unknown';
}
