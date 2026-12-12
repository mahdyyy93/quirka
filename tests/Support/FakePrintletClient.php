<?php

namespace Tests\Support;

use App\Services\Printlet\UnavailablePrintletClient;

/**
 * Test double base: extend and override only the operations a test exercises.
 */
class FakePrintletClient extends UnavailablePrintletClient {}
