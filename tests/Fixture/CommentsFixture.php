<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\I18n\DateTime;
use Cake\TestSuite\Fixture\TestFixture;

/**
 * Comments used by the tests.
 *
 * 1: mentor 2 on report 3, posted long ago
 * 2: intern 4 on report 2, posted just now (still deletable)
 */
class CommentsFixture extends TestFixture
{
    /**
     * @return void
     */
    public function init(): void
    {
        $now = DateTime::now()->format('Y-m-d H:i:s');
        $this->records = [
            [
                'id' => 1,
                'daily_report_id' => 3,
                'user_id' => 2,
                'body' => 'Nice summary of the ORM guide.',
                'created' => '2026-12-01 19:00:00',
                'modified' => '2026-12-01 19:00:00',
            ],
            [
                'id' => 2,
                'daily_report_id' => 2,
                'user_id' => 4,
                'body' => 'I added more detail to my consult.',
                'created' => $now,
                'modified' => $now,
            ],
        ];

        parent::init();
    }
}
