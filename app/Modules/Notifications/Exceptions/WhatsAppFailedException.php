<?php

declare(strict_types=1);

namespace Florex\Notifications\Exceptions;

use RuntimeException;

/**
 * The WhatsApp service refused, was unreachable or is not set up. The message
 * is for staff and the log; customers are never shown it.
 */
class WhatsAppFailedException extends RuntimeException {}
