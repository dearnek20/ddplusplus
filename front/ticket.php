<?php
/**
 * Generate the same 10-character ticket format expected by the game client,
 * using PHP's cryptographically secure random number generator.
 */
if (!function_exists('generateTicket')) {
    function generateTicket()
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $lastIndex = strlen($characters) - 1;
        $ticket = '';

        for ($i = 0; $i < 10; $i++) {
            $ticket .= $characters[random_int(0, $lastIndex)];
        }

        return $ticket;
    }
}
