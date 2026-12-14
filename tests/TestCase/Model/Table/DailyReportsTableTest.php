<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Entity\DailyReport;
use App\Model\Table\DailyReportsTable;
use Cake\I18n\Date;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(DailyReportsTable::class)]
#[CoversClass(DailyReport::class)]
class DailyReportsTableTest extends TestCase
{
    /**
     * @var array<string>
     */
    protected array $fixtures = ['app.Users', 'app.DailyReports', 'app.Comments'];

    protected DailyReportsTable $DailyReports;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->DailyReports = $this->getTableLocator()->get('DailyReports');
    }

    /**
     * Builds an unsaved report for intern 4.
     *
     * @param array<string, mixed> $overrides Form data overrides.
     * @return \App\Model\Entity\DailyReport
     */
    private function newReport(array $overrides = []): DailyReport
    {
        $report = $this->DailyReports->newEntity($overrides + [
            'report_date' => '2026-12-10',
            'report_body' => 'Wrote unit tests',
            'work_hours' => 7.5,
            'condition_score' => 4,
        ]);
        $report->user_id = 4;
        $report->status = DailyReport::STATUS_DRAFT;

        return $report;
    }

    /**
     * @return void
     */
    public function testValidReportIsSaved(): void
    {
        $this->assertNotFalse($this->DailyReports->save($this->newReport()));
    }

    /**
     * @return void
     */
    public function testReportBodyIsRequired(): void
    {
        $report = $this->newReport(['report_body' => '']);

        $this->assertNotEmpty($report->getError('report_body'));
    }

    /**
     * @return void
     */
    public function testWorkHoursAndConditionMustBeInRange(): void
    {
        $report = $this->newReport(['work_hours' => 25, 'condition_score' => 6]);

        $this->assertArrayHasKey('range', $report->getError('work_hours'));
        $this->assertArrayHasKey('range', $report->getError('condition_score'));
    }

    /**
     * @return void
     */
    public function testFutureDateIsRejected(): void
    {
        $report = $this->newReport(['report_date' => Date::today()->addDays(1)->toDateString()]);

        $this->assertArrayHasKey('notInFuture', $report->getError('report_date'));
    }

    /**
     * @return void
     */
    public function testOnlyOneReportPerInternPerDay(): void
    {
        // Intern 4 already has a report on 2026-12-01 (fixture id 3).
        $report = $this->newReport(['report_date' => '2026-12-01']);

        $this->assertFalse($this->DailyReports->save($report));
        $this->assertArrayHasKey('_isUnique', $report->getError('report_date'));
    }

    /**
     * @return void
     */
    public function testConsultNeedsAPriority(): void
    {
        $report = $this->newReport(['consult_body' => 'I am stuck on a bug']);

        $this->assertFalse($this->DailyReports->save($report));
        $this->assertArrayHasKey('consultPriorityRequired', $report->getError('consult_priority'));
    }

    /**
     * @return void
     */
    public function testEmptyConsultIsStoredAsNull(): void
    {
        $report = $this->newReport(['consult_body' => '   ', 'consult_priority' => '']);
        $this->DailyReports->saveOrFail($report);

        $this->assertNull($report->consult_body);
        $this->assertFalse($report->hasConsult());
    }

    /**
     * @return void
     */
    public function testStatusAndOwnerCannotBeMassAssigned(): void
    {
        $report = $this->DailyReports->newEntity([
            'report_body' => 'x',
            'status' => 'reviewed',
            'user_id' => 99,
        ]);

        $this->assertNull($report->status);
        $this->assertNull($report->user_id);
    }

    /**
     * @return void
     */
    public function testMarkSubmitted(): void
    {
        $report = $this->newReport();
        $report->markSubmitted();

        $this->assertSame(DailyReport::STATUS_SUBMITTED, $report->status);
        $this->assertNotNull($report->submitted_at);
        $this->assertFalse($report->isSubmittable());
    }

    /**
     * @return void
     */
    public function testFindSearchFilters(): void
    {
        $ids = fn(array $filters): array => $this->DailyReports
            ->find('search', filters: $filters)
            ->orderBy(['DailyReports.id' => 'ASC'])
            ->all()->extract('id')->toList();

        $this->assertSame([2, 4], $ids(['status' => 'submitted']));
        $this->assertSame([1, 2, 3], $ids(['user_id' => '4']));
        $this->assertSame([3], $ids(['from' => '2026-12-01', 'to' => '2026-12-01', 'user_id' => 4]));
        $this->assertSame([2], $ids(['open_consult' => '1']));
        $this->assertSame([4], $ids(['q' => 'pagination']));
        // Unknown values are ignored instead of breaking the query.
        $this->assertCount(5, $ids(['status' => 'hacked', 'from' => 'not-a-date']));
    }
}
