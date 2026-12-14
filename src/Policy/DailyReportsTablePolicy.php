<?php
declare(strict_types=1);

namespace App\Policy;

use App\Model\Entity\DailyReport;
use Authorization\IdentityInterface;
use Cake\ORM\Query\SelectQuery;

/**
 * Rules for the report list.
 */
class DailyReportsTablePolicy
{
    /**
     * Every logged-in user has a report list (its rows differ by role).
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param mixed $table DailyReports table.
     * @return bool
     */
    public function canIndex(IdentityInterface $identity, mixed $table): bool
    {
        return true;
    }

    /**
     * Intern: own reports (drafts included).
     * Mentor: own interns' reports, without drafts.
     * Admin: every report, without drafts.
     *
     * The query must contain the Users association.
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\DailyReport> $query Query.
     * @return \Cake\ORM\Query\SelectQuery<\App\Model\Entity\DailyReport>
     */
    public function scopeIndex(IdentityInterface $identity, SelectQuery $query): SelectQuery
    {
        /** @var \App\Model\Entity\User $me */
        $me = $identity->getOriginalData();

        if ($me->isIntern()) {
            return $query->where(['DailyReports.user_id' => $me->id]);
        }

        $query->where(['DailyReports.status !=' => DailyReport::STATUS_DRAFT]);
        if ($me->isMentor()) {
            return $query->where(['Users.mentor_id' => $me->id]);
        }
        if ($me->isAdmin()) {
            return $query;
        }

        return $query->where(['1 = 0']);
    }
}
