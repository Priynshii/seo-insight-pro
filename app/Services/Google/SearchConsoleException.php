<?php

namespace App\Services\Google;

use RuntimeException;

/** Message user ko dikhaya ja sakta hai; isme key ya token kabhi nahi hota. */
class SearchConsoleException extends RuntimeException
{
}
