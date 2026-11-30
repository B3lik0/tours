<?php

namespace App\Services\Admin;

use App\Models\Idioma;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * The team rules live here, not in the Filament UI: self changes, the last
 * active admin and session invalidation are enforced for every caller.
 */
final class TeamManager
{
    public const ROLES = ['customer', 'staff', 'admin'];

    public const TEAM_ROLES = ['staff', 'admin'];

    public const LANGUAGES = ['es', 'en'];

    public const RESET_LINK_LIMIT = 3;

    private const RESET_LINK_WINDOW_SECONDS = 3600;

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Create a staff/admin account without a usable password and send the
     * standard reset link so the person picks their own password.
     */
    public function createMember(string $name, string $email, string $role, string $language): User
    {
        $this->requireAdmin();

        $name = trim($name);
        $email = Str::lower(trim($email));

        if (
            $name === ''
            || mb_strlen($name) > 255
            || mb_strlen($email) > 255
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            throw TeamException::invalidData();
        }

        $this->assertTeamRole($role);
        $this->assertLanguage($language);

        $user = DB::transaction(function () use ($name, $email, $role, $language): User {
            if (User::query()->where('email', $email)->exists()) {
                throw TeamException::duplicateEmail();
            }

            $user = new User;

            try {
                $user->forceFill([
                    'name' => $name,
                    'email' => $email,
                    'password' => Str::random(64),
                    'rol_id' => $role,
                    'language' => $language,
                    'activo' => true,
                    'email_verified_at' => now(),
                ])->save();
            } catch (QueryException $exception) {
                // The unique index wins the race between two creates.
                if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                    throw TeamException::duplicateEmail();
                }

                throw $exception;
            }

            $this->audit->log('user.created', 'user', $user->getKey(), null, $this->snapshot($user));

            return $user;
        });

        Password::sendResetLink(['email' => $user->getEmailForPasswordReset()]);

        return $user;
    }

    public function changeRole(User $target, string $role, ?User $actor = null): User
    {
        $actor = $this->requireAdmin($actor);
        $this->assertRole($role);

        return DB::transaction(function () use ($target, $role, $actor): User {
            // Lock the admin rows in id order first so two admins demoting each
            // other serialize instead of deadlocking.
            $this->lockActiveAdmins();
            $locked = $this->lockUser($target);

            if ($locked->getKey() === $actor->getKey()) {
                throw TeamException::ownRole();
            }

            if ($locked->rol_id === $role) {
                return $locked;
            }

            $this->guardLastAdmin($locked, $role !== 'admin');

            $before = $this->snapshot($locked);

            $locked->forceFill(['rol_id' => $role])->save();
            $this->invalidateSessions($locked);
            $this->audit->log('user.role.changed', 'user', $locked->getKey(), $before, $this->snapshot($locked));

            return $locked;
        });
    }

    public function deactivate(User $target, ?User $actor = null): User
    {
        $actor = $this->requireAdmin($actor);

        return DB::transaction(function () use ($target, $actor): User {
            $this->lockActiveAdmins();
            $locked = $this->lockUser($target);

            if ($locked->getKey() === $actor->getKey()) {
                throw TeamException::ownDeactivation();
            }

            if (! $locked->activo) {
                return $locked;
            }

            $this->guardLastAdmin($locked, true);

            $before = $this->snapshot($locked);

            $locked->forceFill(['activo' => false])->save();
            $this->invalidateSessions($locked);
            $this->audit->log('user.deactivated', 'user', $locked->getKey(), $before, $this->snapshot($locked));

            return $locked;
        });
    }

    public function reactivate(User $target, ?User $actor = null): User
    {
        $this->requireAdmin($actor);

        return DB::transaction(function () use ($target): User {
            $locked = $this->lockUser($target);

            if ($locked->activo) {
                return $locked;
            }

            $before = $this->snapshot($locked);

            $locked->forceFill(['activo' => true])->save();
            $this->invalidateSessions($locked);
            $this->audit->log('user.reactivated', 'user', $locked->getKey(), $before, $this->snapshot($locked));

            return $locked;
        });
    }

    /**
     * The artisan command keeps working with zero existing admins, so this
     * entry point deliberately has no admin actor requirement.
     */
    public function promoteToAdmin(User $target): User
    {
        $this->assertRole('admin');

        return DB::transaction(function () use ($target): User {
            $locked = $this->lockUser($target);

            if ($locked->rol_id === 'admin') {
                return $locked;
            }

            $before = $this->snapshot($locked);

            $locked->forceFill(['rol_id' => 'admin'])->save();
            $this->invalidateSessions($locked);
            $this->audit->log('user.role.changed', 'user', $locked->getKey(), $before, $this->snapshot($locked));

            return $locked;
        });
    }

    public function sendPasswordResetLink(User $target, ?User $actor = null): void
    {
        $this->requireAdmin($actor);

        $key = 'admin-password-reset|'.$target->getKey();

        if (RateLimiter::tooManyAttempts($key, self::RESET_LINK_LIMIT)) {
            throw TeamException::resetThrottled(RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, self::RESET_LINK_WINDOW_SECONDS);

        // The broker decides whether to send; the admin only gets a neutral
        // confirmation, so a delivery failure is never disclosed.
        Password::sendResetLink(['email' => $target->getEmailForPasswordReset()]);

        $this->audit->log('user.password_reset_link_sent', 'user', $target->getKey());
    }

    private function requireAdmin(?User $actor = null): User
    {
        $actor ??= auth()->user();

        if (! $actor instanceof User || $actor->activo === false || ! $actor->isAdmin()) {
            throw new AuthorizationException(__('admin.forbidden'));
        }

        return $actor;
    }

    private function assertRole(string $role): void
    {
        if (
            ! in_array($role, self::ROLES, true)
            || ! Rol::query()->whereKey($role)->where('activo', true)->exists()
        ) {
            throw TeamException::invalidRole();
        }
    }

    private function assertTeamRole(string $role): void
    {
        $this->assertRole($role);

        if (! in_array($role, self::TEAM_ROLES, true)) {
            throw TeamException::invalidTeamRole();
        }
    }

    private function assertLanguage(string $language): void
    {
        if (
            ! in_array($language, self::LANGUAGES, true)
            || ! Idioma::query()->whereKey($language)->where('activo', true)->exists()
        ) {
            throw TeamException::invalidLanguage();
        }
    }

    /**
     * @return array{rol_id: string, activo: bool}
     */
    private function snapshot(User $user): array
    {
        return ['rol_id' => (string) $user->rol_id, 'activo' => (bool) $user->activo];
    }

    private function lockUser(User $target): User
    {
        return User::query()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();
    }

    private function lockActiveAdmins(): void
    {
        User::query()
            ->where('rol_id', 'admin')
            ->where('activo', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id');
    }

    private function guardLastAdmin(User $target, bool $losesAdmin): void
    {
        if (! $losesAdmin || $target->rol_id !== 'admin' || ! $target->activo) {
            return;
        }

        // The count is read inside the transaction, after the admin rows are
        // locked, so a concurrent demotion cannot leave the panel without one.
        $remaining = User::query()
            ->where('rol_id', 'admin')
            ->where('activo', true)
            ->lockForUpdate()
            ->get(['id'])
            ->count();

        if ($remaining <= 1) {
            throw TeamException::lastAdmin();
        }
    }

    /**
     * Rotate the remember token and drop the stored sessions so the person is
     * signed out everywhere on the next request.
     */
    private function invalidateSessions(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if (config('session.driver') !== 'database') {
            return;
        }

        DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $user->getKey())
            ->delete();
    }
}
