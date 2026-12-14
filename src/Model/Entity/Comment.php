<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Comment Entity: one message in the discussion under a daily report.
 *
 * @property int $id
 * @property int $daily_report_id
 * @property int $user_id
 * @property string $body
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 *
 * @property \App\Model\Entity\DailyReport $daily_report
 * @property \App\Model\Entity\User $user
 */
class Comment extends Entity
{
    /**
     * Only the text comes from the form. The report and the author are
     * set by the controller.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'body' => true,
    ];
}
