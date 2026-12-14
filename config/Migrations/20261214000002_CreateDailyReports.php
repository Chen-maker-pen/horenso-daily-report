<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Creates the `daily_reports` table.
 *
 * Each row is one intern's Ho-Ren-So entry for one day:
 * - report_body  : 報告 (Hokoku)  what I did
 * - update_body  : 連絡 (Renraku) information for the team
 * - consult_body : 相談 (Sodan)   a question or blocker
 */
class CreateDailyReports extends BaseMigration
{
    /**
     * Change Method.
     *
     * @return void
     */
    public function change(): void
    {
        $this->table('daily_reports')
            ->addColumn('user_id', 'integer', ['null' => false])
            ->addColumn('report_date', 'date', ['null' => false])
            ->addColumn('report_body', 'text', ['null' => false])
            ->addColumn('work_hours', 'decimal', ['precision' => 4, 'scale' => 1, 'null' => false, 'default' => 0])
            ->addColumn('update_body', 'text', ['null' => true, 'default' => null])
            ->addColumn('consult_body', 'text', ['null' => true, 'default' => null])
            ->addColumn('consult_priority', 'string', ['limit' => 10, 'null' => true, 'default' => null])
            ->addColumn('consult_resolved', 'boolean', ['null' => false, 'default' => false])
            ->addColumn('tomorrow_plan', 'text', ['null' => true, 'default' => null])
            ->addColumn('condition_score', 'tinyinteger', ['null' => false, 'default' => 3])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'draft'])
            ->addColumn('submitted_at', 'datetime', ['null' => true, 'default' => null])
            ->addColumn('reviewed_by', 'integer', ['null' => true, 'default' => null])
            ->addColumn('reviewed_at', 'datetime', ['null' => true, 'default' => null])
            ->addColumn('created', 'datetime', ['null' => false])
            ->addColumn('modified', 'datetime', ['null' => false])
            // Business rule enforced by the database too: one report per intern per day.
            ->addIndex(['user_id', 'report_date'], ['unique' => true, 'name' => 'UNIQUE_REPORT_PER_DAY'])
            ->addIndex(['status'])
            ->addIndex(['report_date'])
            ->addIndex(['reviewed_by'])
            ->addForeignKey('user_id', 'users', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
            ])
            ->addForeignKey('reviewed_by', 'users', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'NO_ACTION',
            ])
            ->create();
    }
}
