<?php

namespace App\Services\Admin;

use RuntimeException;

/**
 * A team change that the business rules forbid, with a message ready for the UI.
 */
final class TeamException extends RuntimeException
{
    public static function ownRole(): self
    {
        return new self(__('admin.team.errors.own_role'));
    }

    public static function ownDeactivation(): self
    {
        return new self(__('admin.team.errors.own_deactivation'));
    }

    public static function lastAdmin(): self
    {
        return new self(__('admin.team.errors.last_admin'));
    }

    public static function invalidRole(): self
    {
        return new self(__('admin.team.errors.invalid_role'));
    }

    public static function invalidTeamRole(): self
    {
        return new self(__('admin.team.errors.invalid_team_role'));
    }

    public static function invalidLanguage(): self
    {
        return new self(__('admin.team.errors.invalid_language'));
    }

    public static function duplicateEmail(): self
    {
        return new self(__('admin.team.errors.duplicate_email'));
    }

    public static function invalidData(): self
    {
        return new self(__('admin.team.errors.invalid_data'));
    }

    public static function resetThrottled(int $seconds): self
    {
        return new self(__('admin.team.errors.reset_throttled', ['seconds' => $seconds]));
    }
}
