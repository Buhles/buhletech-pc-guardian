<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A predefined PowerShell script failed, timed out or returned unreadable output.
 * The message is written for the person using the dashboard.
 */
class PowerShellException extends RuntimeException
{
    //
}
