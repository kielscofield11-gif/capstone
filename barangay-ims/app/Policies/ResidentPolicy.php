<?php

namespace App\Policies;

/**
 * Residents create their own user (client) accounts via public
 * self-registration (/portal/register). Staff never create client
 * accounts for a resident — the secretary only reviews self-registered
 * accounts, links them to a resident record, and activates them
 * (see UserController / UserPolicy).
 */
class ResidentPolicy extends CoreRecordPolicy
{
}
