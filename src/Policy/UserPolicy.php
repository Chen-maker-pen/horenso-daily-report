<?php
declare(strict_types=1);

namespace App\Policy;

use App\Model\Entity\User;
use Authorization\IdentityInterface;

/**
 * Rules for one User record.
 *
 * Each method answers "can $identity do this to $user?". The controller calls
 * `$this->Authorization->authorize($user, 'edit')`, which runs `canEdit()`.
 */
class UserPolicy
{
    /**
     * Only admins create users.
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \App\Model\Entity\User $user New user.
     * @return bool
     */
    public function canAdd(IdentityInterface $identity, User $user): bool
    {
        return $this->current($identity)->isAdmin();
    }

    /**
     * Admins see everyone, a mentor sees their own interns, and anyone
     * can see their own profile.
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \App\Model\Entity\User $user User being viewed.
     * @return bool
     */
    public function canView(IdentityInterface $identity, User $user): bool
    {
        $me = $this->current($identity);

        return $me->isAdmin()
            || $me->id === $user->id
            || ($me->isMentor() && $user->mentor_id === $me->id);
    }

    /**
     * Only admins edit users (role, mentor, active flag).
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \App\Model\Entity\User $user User being edited.
     * @return bool
     */
    public function canEdit(IdentityInterface $identity, User $user): bool
    {
        return $this->current($identity)->isAdmin();
    }

    /**
     * Admins can deactivate other users, but never themselves
     * (otherwise the last admin could lock everyone out).
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \App\Model\Entity\User $user User being deactivated.
     * @return bool
     */
    public function canToggleActive(IdentityInterface $identity, User $user): bool
    {
        $me = $this->current($identity);

        return $me->isAdmin() && $me->id !== $user->id;
    }

    /**
     * Unwraps the identity to our User entity.
     *
     * @param \Authorization\IdentityInterface $identity Identity.
     * @return \App\Model\Entity\User
     */
    protected function current(IdentityInterface $identity): User
    {
        /** @var \App\Model\Entity\User $user */
        $user = $identity->getOriginalData();

        return $user;
    }
}
