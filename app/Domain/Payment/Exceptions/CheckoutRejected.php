<?php

declare(strict_types=1);

namespace App\Domain\Payment\Exceptions;

use Illuminate\Validation\ValidationException;

/** The provider rejected checkout creation, rather than local validation failing. */
final class CheckoutRejected extends ValidationException {}
