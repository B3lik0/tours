<?php

namespace App\Services\Stripe;

use RuntimeException;

class InvalidWebhookSignature extends RuntimeException {}
