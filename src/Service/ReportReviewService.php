<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\DailyReport;
use App\Model\Entity\User;
use App\Model\Table\CommentsTable;
use App\Model\Table\DailyReportsTable;
use Cake\I18n\DateTime;
use DomainException;

/**
 * Business logic for a mentor reviewing a daily report.
 *
 * Why a service and not the controller? A review changes several things at
 * once (status, reviewer, time, maybe a comment). Keeping that in one class:
 * - makes the rules easy to unit test without HTTP,
 * - wraps every change in one database transaction (all or nothing),
 * - keeps the controller thin.
 */
class ReportReviewService
{
    /**
     * @param \App\Model\Table\DailyReportsTable $reports DailyReports table.
     * @param \App\Model\Table\CommentsTable $comments Comments table.
     */
    public function __construct(
        private DailyReportsTable $reports,
        private CommentsTable $comments,
    ) {
    }

    /**
     * Mark the report as reviewed (approved). An optional comment is saved
     * in the same transaction.
     *
     * @param \App\Model\Entity\DailyReport $report Submitted report.
     * @param \App\Model\Entity\User $mentor Reviewing mentor.
     * @param string|null $comment Optional feedback.
     * @return bool
     */
    public function approve(DailyReport $report, User $mentor, ?string $comment = null): bool
    {
        $this->assertSubmitted($report);

        return $this->applyReview($report, $mentor, DailyReport::STATUS_REVIEWED, $comment);
    }

    /**
     * Send the report back to the intern. A comment explaining what to fix
     * is required, so the intern always knows why.
     *
     * @param \App\Model\Entity\DailyReport $report Submitted report.
     * @param \App\Model\Entity\User $mentor Reviewing mentor.
     * @param string $comment What needs to change.
     * @return bool
     */
    public function requestRevision(DailyReport $report, User $mentor, string $comment): bool
    {
        $this->assertSubmitted($report);
        if (trim($comment) === '') {
            throw new DomainException(__('Please explain what needs to be revised.'));
        }

        return $this->applyReview($report, $mentor, DailyReport::STATUS_NEEDS_REVISION, $comment);
    }

    /**
     * Mark the consult (相談) as answered.
     *
     * @param \App\Model\Entity\DailyReport $report Report with a consult.
     * @return bool
     */
    public function resolveConsult(DailyReport $report): bool
    {
        if (!$report->hasConsult()) {
            throw new DomainException(__('This report has no consult.'));
        }
        $report->consult_resolved = true;

        return (bool)$this->reports->save($report);
    }

    /**
     * Change status and save the optional comment atomically.
     *
     * @param \App\Model\Entity\DailyReport $report Report.
     * @param \App\Model\Entity\User $mentor Mentor.
     * @param string $status New status.
     * @param string|null $comment Comment text.
     * @return bool
     */
    private function applyReview(DailyReport $report, User $mentor, string $status, ?string $comment): bool
    {
        return (bool)$this->reports->getConnection()->transactional(
            function () use ($report, $mentor, $status, $comment): bool {
                $report->status = $status;
                $report->reviewed_by = $mentor->id;
                $report->reviewed_at = DateTime::now();
                if (!$this->reports->save($report)) {
                    return false;
                }

                if ($comment !== null && trim($comment) !== '') {
                    $entity = $this->comments->newEntity(['body' => $comment]);
                    $entity->daily_report_id = $report->id;
                    $entity->user_id = $mentor->id;
                    if (!$this->comments->save($entity)) {
                        // Returning false rolls back the status change too.
                        return false;
                    }
                }

                return true;
            },
        );
    }

    /**
     * @param \App\Model\Entity\DailyReport $report Report.
     * @return void
     */
    private function assertSubmitted(DailyReport $report): void
    {
        if ($report->status !== DailyReport::STATUS_SUBMITTED) {
            throw new DomainException(__('Only submitted reports can be reviewed.'));
        }
    }
}
