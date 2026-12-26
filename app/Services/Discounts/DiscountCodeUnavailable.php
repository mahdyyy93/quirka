<?php

namespace App\Services\Discounts;

use RuntimeException;

/**
 * A code that cannot be used for this order; the message is safe to show the customer.
 */
class DiscountCodeUnavailable extends RuntimeException {}
