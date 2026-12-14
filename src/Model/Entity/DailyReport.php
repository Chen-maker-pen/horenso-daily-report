<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\I18n\DateTime;
use Cake\ORM\Entity;

/**
 * DailyReport Entity: one intern's Ho-Ren-So entry for one day.
 *
 * - report_body  : 報告 (Hokoku)  what I did
 * - update_body  : 連絡 (Renraku) information for the team
 * - consult_body : 相談 (Sodan)   a question or blocker
 *
 * Status flow: draft -> submitted -> reviewed
 *                          \-> needs_revision -> submitted ...
 *
 * @property int $id
 * @property int $user_id
 * @property \Cake\I18n\Date $report_date
 * @property string $report_body
 * @property float|string $work_hours
 * @property string|null $update_body
 * @property string|null $consult_body
 * @property string|null $consult_priority
 * @property bool $consult_resolved
 * @property string|null $tomorrow_plan
 * @property int $condition_score
 * @property string $status
 * @property \Cake\I18n\DateTime|null $submitted_at
 * @property int|null $reviewed_by
 * @property \Cake\I18n\DateTime|null $reviewed_at
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 *
 * @property \App\Model\Entity\User $user
 * @property \App\Model\Entity\User|null $reviewer
 * @property array<\App\Model\Entity\Comment> $comments
 */
class DailyReport extends Entity
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_NEEDS_REVISION = 'needs_revision';
    public const STATUS_REVIEWED = 'reviewed';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SUBMITTED,
        self::STATUS_NEEDS_REVISION,
        self::STATUS_REVIEWED,
    ];

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_URGENT = 'urgent';

    public const PRIORITIES = [self::PRIORITY_LOW, self::PRIORITY_NORMAL, self::PRIORITY_URGENT];

    /**
     * Only the fields an intern types into the form are mass assignable.
     * `user_id`, `status` and the review columns are set by code, never
     * by request data.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'report_date' => true,
        'report_body' => true,
        'work_hours' => true,
        'update_body' => true,
        'consult_body' => true,
        'consult_priority' => true,
        'tomorrow_plan' => true,
        'condition_score' => true,
    ];

    /**
     * Translated status names.
     *
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_DRAFT => __('Draft'),
            self::STATUS_SUBMITTED => __('Submitted'),
            self::STATUS_NEEDS_REVISION => __('Needs revision'),
            self::STATUS_REVIEWED => __('Reviewed'),
        ];
    }

    /**
     * Translated consult priority names.
     *
     * @return array<string, string>
     */
    public static function priorityLabels(): array
    {
        return [
            self::PRIORITY_LOW => __('Low'),
            self::PRIORITY_NORMAL => __('Normal'),
            self::PRIORITY_URGENT => __('Urgent'),
        ];
    }

    /**
     * @return string
     */
    public function priorityLabel(): string
    {
        return self::priorityLabels()[$this->consult_priority] ?? '';
    }

    /**
     * The author can still change the report while it is not reviewed.
     *
     * @return bool
     */
    public function isEditable(): bool
    {
        return $this->status !== self::STATUS_REVIEWED;
    }

    /**
     * Draft and "needs revision" reports can be (re)submitted.
     *
     * @return bool
     */
    public function isSubmittable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_NEEDS_REVISION], true);
    }

    /**
     * Does this report contain a consult (相談)?
     *
     * @return bool
     */
    public function hasConsult(): bool
    {
        return $this->consult_body !== null && trim($this->consult_body) !== '';
    }

    /**
     * Move the report to "submitted" and stamp the time. A resubmitted
     * report waits for a fresh review, so the old review is cleared.
     *
     * @return void
     */
    public function markSubmitted(): void
    {
        $this->status = self::STATUS_SUBMITTED;
        $this->submitted_at = DateTime::now();
        $this->reviewed_by = null;
        $this->reviewed_at = null;
    }

    /**
     * Empty consult text should be stored as NULL, not as ''.
     *
     * @param string|null $value Consult text.
     * @return string|null
     */
    protected function _setConsultBody(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * Without a consult there is no priority; store NULL instead of ''.
     *
     * @param string|null $value Priority.
     * @return string|null
     */
    protected function _setConsultPriority(?string $value): ?string
    {
        return $value === '' ? null : $value;
    }

    /**
     * @param string|null $value Update text.
     * @return string|null
     */
    protected function _setUpdateBody(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
