<?php
declare(strict_types=1);

use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Migrations\BaseSeed;

/**
 * Demo daily reports for the last 5 days, so the dashboard and
 * review screens have realistic data to show.
 *
 * Status pattern per intern (oldest to newest):
 *   reviewed, reviewed, reviewed, submitted, submitted (today: draft for some)
 */
class DailyReportsSeed extends BaseSeed
{
    /**
     * Seeds that must run first.
     *
     * @return array<string>
     */
    public function getDependencies(): array
    {
        return ['UsersSeed'];
    }

    /**
     * Run Method.
     *
     * @return void
     */
    public function run(): void
    {
        // intern id => mentor id
        $interns = [4 => 2, 5 => 2, 6 => 3, 7 => 3];

        $tasks = [
            'Read the CakePHP 5 ORM guide and tried custom finders.',
            'Built the login form and wrote validation rules for email.',
            'Fixed a pagination bug on the user list page.',
            'Wrote PHPUnit tests for the UsersTable validation.',
            'Joined code review and fixed PHPCS warnings.',
        ];
        $updates = [
            null,
            'I will join the morning meeting 30 minutes late tomorrow.',
            null,
            'The staging server password was changed; new one is in the team vault.',
            null,
        ];
        $consults = [
            null,
            null,
            'Should validation logic live in the Table class or in a Form class?',
            null,
            'My migration fails on MySQL with a foreign key error. Could you check it with me?',
        ];
        $priorities = [null, null, 'normal', null, 'urgent'];

        $now = DateTime::now()->format('Y-m-d H:i:s');
        $rows = [];
        foreach ($interns as $internId => $mentorId) {
            for ($i = 0; $i < 5; $i++) {
                $daysAgo = 5 - $i;
                $date = Date::today()->subDays($daysAgo);
                $status = $i < 3 ? 'reviewed' : 'submitted';
                $submittedAt = $date->toDateString() . ' 18:00:00';

                $rows[] = [
                    'user_id' => $internId,
                    'report_date' => $date->toDateString(),
                    'report_body' => $tasks[$i],
                    'work_hours' => 7.5 + ($i % 2) * 0.5,
                    'update_body' => $updates[$i],
                    'consult_body' => $consults[$i],
                    'consult_priority' => $priorities[$i],
                    'consult_resolved' => $consults[$i] !== null && $status === 'reviewed',
                    'tomorrow_plan' => 'Continue with: ' . strtolower($tasks[($i + 1) % 5]),
                    'condition_score' => 3 + ($internId + $i) % 3,
                    'status' => $status,
                    'submitted_at' => $submittedAt,
                    'reviewed_by' => $status === 'reviewed' ? $mentorId : null,
                    'reviewed_at' => $status === 'reviewed' ? $date->toDateString() . ' 19:30:00' : null,
                    'created' => $submittedAt,
                    'modified' => $now,
                ];
            }
        }

        // Today's report is still a draft for two interns.
        foreach ([4, 6] as $internId) {
            $rows[] = [
                'user_id' => $internId,
                'report_date' => Date::today()->toDateString(),
                'report_body' => 'Working on the daily report search form (in progress).',
                'work_hours' => 4.0,
                'update_body' => null,
                'consult_body' => null,
                'consult_priority' => null,
                'consult_resolved' => false,
                'tomorrow_plan' => null,
                'condition_score' => 4,
                'status' => 'draft',
                'submitted_at' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'created' => $now,
                'modified' => $now,
            ];
        }

        $this->table('daily_reports')->insert($rows)->save();
    }
}
