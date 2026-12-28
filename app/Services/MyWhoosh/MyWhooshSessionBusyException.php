<?php
namespace App\Services\MyWhoosh;
/** Login refused because official app holds the single MyWhoosh session.
 *  Evidence (sibling clients, Dec 2026): login is refused, app stays logged
 *  in, and a previously stored token keeps working. So this is a defer-and-
 *  retry signal, never a reason to hammer login during a ride. */
class MyWhooshSessionBusyException extends MyWhooshException {
    public static function isBusyMessage(string $m): bool {
        return stripos($m,'already logged in')!==false || stripos($m,'another device')!==false;
    }
}
