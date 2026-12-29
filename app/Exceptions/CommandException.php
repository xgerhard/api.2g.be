<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\Response;

/**
 * The message is the chat reply. Always a 200, bots replace the text of other statuses with their own error.
 */
class CommandException extends Exception implements ShouldntReport
{
    public function render(): Response
    {
        return response($this->getMessage());
    }
}
