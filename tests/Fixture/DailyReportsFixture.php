<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * Daily reports used by the tests (see UsersFixture for the users).
 *
 * 1: intern 4, draft
 * 2: intern 4, submitted, open urgent consult
 * 3: intern 4, reviewed by mentor 2
 * 4: intern 5 (mentor 3), submitted
 * 5: intern 5, draft
 */
class DailyReportsFixture extends TestFixture
{
    /**
     * @return void
     */
    public function init(): void
    {
        $base = [
            'work_hours' => 8.0,
            'update_body' => null,
            'consult_body' => null,
            'consult_priority' => null,
            'consult_resolved' => false,
            'tomorrow_plan' => null,
            'condition_score' => 4,
            'submitted_at' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'created' => '2026-12-01 18:00:00',
            'modified' => '2026-12-01 18:00:00',
        ];

        $this->records = [
            ['id' => 1, 'user_id' => 4, 'report_date' => '2026-12-03', 'status' => 'draft',
                'report_body' => 'Draft about migrations'] + $base,
            ['id' => 2, 'user_id' => 4, 'report_date' => '2026-12-02', 'status' => 'submitted',
                'report_body' => 'Built the login page', 'consult_body' => 'How do I test policies?',
                'consult_priority' => 'urgent', 'submitted_at' => '2026-12-02 18:00:00'] + $base,
            ['id' => 3, 'user_id' => 4, 'report_date' => '2026-12-01', 'status' => 'reviewed',
                'report_body' => 'Read the ORM guide', 'submitted_at' => '2026-12-01 18:00:00',
                'reviewed_by' => 2, 'reviewed_at' => '2026-12-01 19:00:00'] + $base,
            ['id' => 4, 'user_id' => 5, 'report_date' => '2026-12-02', 'status' => 'submitted',
                'report_body' => 'Fixed pagination bug', 'submitted_at' => '2026-12-02 18:00:00'] + $base,
            ['id' => 5, 'user_id' => 5, 'report_date' => '2026-12-03', 'status' => 'draft',
                'report_body' => 'Secret draft of Yamada'] + $base,
        ];

        parent::init();
    }
}
