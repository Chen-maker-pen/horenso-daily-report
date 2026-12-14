<?php
declare(strict_types=1);

namespace App\Policy;

use App\Model\Entity\User;
use Authorization\IdentityInterface;
use Cake\ORM\Query\SelectQuery;

/**
 * Rules for the Users table as a whole (lists, not single records).
 */
class UsersTablePolicy
{
    /**
     * Admins and mentors can open the user list. Interns cannot.
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \App\Model\Table\UsersTable $table Users table.
     * @return bool
     */
    public function canIndex(IdentityInterface $identity, mixed $table): bool
    {
        /** @var \App\Model\Entity\User $me */
        $me = $identity->getOriginalData();

        return $me->isAdmin() || $me->isMentor();
    }

    /**
     * Scope: limits WHICH rows a user sees in the list.
     * Admin: everyone. Mentor: only their own interns. Intern: nobody.
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\User> $query Query to narrow.
     * @return \Cake\ORM\Query\SelectQuery<\App\Model\Entity\User>
     */
    public function scopeIndex(IdentityInterface $identity, SelectQuery $query): SelectQuery
    {
        /** @var \App\Model\Entity\User $me */
        $me = $identity->getOriginalData();

        if ($me->isAdmin()) {
            return $query;
        }
        if ($me->role === User::ROLE_MENTOR) {
            return $query->where(['Users.mentor_id' => $me->id]);
        }

        // Fail closed: return no rows.
        return $query->where(['1 = 0']);
    }
}
