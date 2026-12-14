<?php
declare(strict_types=1);

use Migrations\BaseSeed;

/**
 * Demo comments: a mentor answer and an intern reply on every reviewed
 * report that had a consult (相談).
 */
class CommentsSeed extends BaseSeed
{
    /**
     * Seeds that must run first.
     *
     * @return array<string>
     */
    public function getDependencies(): array
    {
        return ['UsersSeed', 'DailyReportsSeed'];
    }

    /**
     * Run Method.
     *
     * @return void
     */
    public function run(): void
    {
        $reports = $this->fetchAll(
            "SELECT id, user_id, reviewed_by, reviewed_at FROM daily_reports
             WHERE status = 'reviewed' AND consult_body IS NOT NULL",
        );

        $rows = [];
        foreach ($reports as $report) {
            $rows[] = [
                'daily_report_id' => $report['id'],
                'user_id' => $report['reviewed_by'],
                'body' => 'Good question. Put rules about one field in the Table validator, '
                    . 'and rules that need the database (like uniqueness) in buildRules().',
                'created' => $report['reviewed_at'],
                'modified' => $report['reviewed_at'],
            ];
            $rows[] = [
                'daily_report_id' => $report['id'],
                'user_id' => $report['user_id'],
                'body' => 'Thank you! I moved the unique check into buildRules().',
                'created' => $report['reviewed_at'],
                'modified' => $report['reviewed_at'],
            ];
        }

        if ($rows) {
            $this->table('comments')->insert($rows)->save();
        }
    }
}
