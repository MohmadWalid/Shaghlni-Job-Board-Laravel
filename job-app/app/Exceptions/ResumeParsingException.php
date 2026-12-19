<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The uploaded resume itself is unusable (scanned image, empty, corrupt).
 *
 * This is a user error, not a system fault: the message is written for the
 * end user and is safe to display as-is.
 */
class ResumeParsingException extends RuntimeException
{
}
