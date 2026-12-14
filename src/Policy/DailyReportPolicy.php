<?php
declare(strict_types=1);

namespace App\Policy;

use App\Model\Entity\DailyReport;
use App\Model\Entity\User;
use Authorization\IdentityInterface;

/**
 * Rules for one daily report.
 *
 * - Interns write and manage their own reports.
 * - Drafts are private: only the author sees them.
 * - A mentor sees the non-draft reports of their own interns.
 * - Admins see every non-draft report (read only).
 */
class DailyReportPolicy
{
    /**
     * Only interns write daily reports.
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \App\Model\Entity\DailyReport $report New report.
     * @return bool
     */
    public function canAdd(IdentityInterface $identity, DailyReport $report): bool
    {
        return $this->me($identity)->isIntern();
    }

    /**
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \App\Model\Entity\DailyReport $report Report.
     * @return bool
     */
    public function canView(IdentityInterface $identity, DailyReport $report): bool
    {
        $me = $this->me($identity);
        if ($this->isOwner($me, $report)) {
            return true;
        }
        if ($report->status === DailyReport::STATUS_DRAFT) {
            return false;
        }

        return $me->isAdmin() || $this->isMentorOf($me, $report);
    }

    /**
     * The author can edit until the mentor marks it as reviewed.
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \App\Model\Entity\DailyReport $report Report.
     * @return bool
     */
    public function canEdit(IdentityInterface $identity, DailyReport $report): bool
    {
        return $this->isOwner($this->me($identity), $report) && $report->isEditable();
    }

    /**
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \App\Model\Entity\DailyReport $report Report.
     * @return bool
     */
    public function canSubmit(IdentityInterface $identity, DailyReport $report): bool
    {
        return $this->isOwner($this->me($identity), $report) && $report->isSubmittable();
    }

    /**
     * Only drafts can be deleted, so the mentor never loses a report they
     * have already seen.
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \App\Model\Entity\DailyReport $report Report.
     * @return bool
     */
    public function canDelete(IdentityInterface $identity, DailyReport $report): bool
    {
        return $this->isOwner($this->me($identity), $report)
            && $report->status === DailyReport::STATUS_DRAFT;
    }

    /**
     * Only the intern's own mentor reviews, and only submitted reports.
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \App\Model\Entity\DailyReport $report Report (with Users loaded).
     * @return bool
     */
    public function canReview(IdentityInterface $identity, DailyReport $report): bool
    {
        return $this->isMentorOf($this->me($identity), $report)
            && $report->status === DailyReport::STATUS_SUBMITTED;
    }

    /**
     * The mentor marks an open consult as answered.
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \App\Model\Entity\DailyReport $report Report (with Users loaded).
     * @return bool
     */
    public function canResolveConsult(IdentityInterface $identity, DailyReport $report): bool
    {
        return $this->isMentorOf($this->me($identity), $report)
            && $report->status !== DailyReport::STATUS_DRAFT
            && $report->hasConsult()
            && !$report->consult_resolved;
    }

    /**
     * Comments are for the author and their mentor (and admins), once the
     * report has left draft. A draft has no reader yet.
     *
     * @param \Authorization\IdentityInterface $identity Logged-in user.
     * @param \App\Model\Entity\DailyReport $report Report (with Users loaded).
     * @return bool
     */
    public function canComment(IdentityInterface $identity, DailyReport $report): bool
    {
        if ($report->status === DailyReport::STATUS_DRAFT) {
            return false;
        }
        $me = $this->me($identity);

        return $this->isOwner($me, $report) || $this->isMentorOf($me, $report) || $me->isAdmin();
    }

    /**
     * @param \App\Model\Entity\User $me Logged-in user.
     * @param \App\Model\Entity\DailyReport $report Report.
     * @return bool
     */
    protected function isOwner(User $me, DailyReport $report): bool
    {
        return $report->user_id === $me->id;
    }

    /**
     * Needs the report's author loaded (contain Users).
     *
     * @param \App\Model\Entity\User $me Logged-in user.
     * @param \App\Model\Entity\DailyReport $report Report.
     * @return bool
     */
    protected function isMentorOf(User $me, DailyReport $report): bool
    {
        return $me->isMentor()
            && $report->user !== null
            && $report->user->mentor_id === $me->id;
    }

    /**
     * @param \Authorization\IdentityInterface $identity Identity.
     * @return \App\Model\Entity\User
     */
    protected function me(IdentityInterface $identity): User
    {
        /** @var \App\Model\Entity\User $user */
        $user = $identity->getOriginalData();

        return $user;
    }
}
