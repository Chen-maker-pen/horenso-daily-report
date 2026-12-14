<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Model\Table\DailyReportsTable;
use App\Model\Table\UsersTable;
use App\Service\DashboardService;
use Cake\I18n\Date;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * "Today" is fixed to Thursday 2026-12-03 so the numbers never depend on
 * the day the tests run.
 */
#[CoversClass(DashboardService::class)]
#[CoversClass(DailyReportsTable::class)]
class DashboardServiceTest extends TestCase
{
    /**
     * @var array<string>
     */
    protected array $fixtures = ['app.Users', 'app.DailyReports', 'app.Comments'];

    private DailyReportsTable $reports;
    private UsersTable $users;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->reports = $this->getTableLocator()->get('DailyReports');
        $this->users = $this->getTableLocator()->get('Users');
    }

    /**
     * @param string $today Y-m-d.
     * @return \App\Service\DashboardService
     */
    private function service(string $today = '2026-12-03'): DashboardService
    {
        return new DashboardService($this->reports, $this->users, new Date($today));
    }

    /**
     * @return void
     */
    public function testInternDashboard(): void
    {
        $data = $this->service()->forIntern($this->users->get(4));

        $this->assertSame(1, $data['todayReport']->id, 'today = the draft');
        $this->assertSame(2, $data['weekCount'], 'Mon to Thu, drafts not counted');
        $this->assertSame(4, $data['weekDays']);
        $this->assertSame(1, $data['openConsultCount']);
        $this->assertEqualsWithDelta(4.0, (float)$data['avgCondition'], 0.01);
        $this->assertSame([1, 2, 3], $data['recent']->extract('id')->toList());
        $this->assertTrue($data['needsRevision']->isEmpty());
    }

    /**
     * @return void
     */
    public function testInternWithoutReportToday(): void
    {
        $data = $this->service('2026-12-04')->forIntern($this->users->get(4));

        $this->assertNull($data['todayReport']);
    }

    /**
     * @return void
     */
    public function testMentorDashboard(): void
    {
        $data = $this->service('2026-12-02')->forMentor($this->users->get(2));

        // Intern 6 is inactive, so only intern 4 is listed.
        $this->assertSame([4], $data['interns']->extract('id')->toList());
        $this->assertSame([4], array_keys($data['todayByIntern']));
        $this->assertSame(1, $data['waitingCount']);
        $this->assertSame([2], $data['waiting']->extract('id')->toList());
        $this->assertSame(1, $data['openConsultCount']);
    }

    /**
     * @return void
     */
    public function testMentorDoesNotCountDraftAsSubmittedToday(): void
    {
        $data = $this->service('2026-12-03')->forMentor($this->users->get(2));

        $this->assertSame([], $data['todayByIntern'], 'report 1 is only a draft');
    }

    /**
     * @return void
     */
    public function testMentorSeesLowConditionReports(): void
    {
        $report = $this->reports->get(2);
        $report->condition_score = 1;
        $this->reports->saveOrFail($report);

        $data = $this->service()->forMentor($this->users->get(2));

        $this->assertSame([2], $data['lowCondition']->extract('id')->toList());
    }

    /**
     * @return void
     */
    public function testMentorOnlySeesOwnInterns(): void
    {
        $data = $this->service('2026-12-02')->forMentor($this->users->get(3));

        $this->assertSame([5], $data['interns']->extract('id')->toList());
        $this->assertSame([4], $data['waiting']->extract('id')->toList());
        $this->assertSame(0, $data['openConsultCount']);
    }

    /**
     * @return void
     */
    public function testAdminDashboard(): void
    {
        $data = $this->service('2026-12-02')->forAdmin();

        $this->assertEquals(['admin' => 1, 'mentor' => 2, 'intern' => 2], $data['roleCounts']);
        $this->assertSame(2, $data['submittedToday']);
        $this->assertSame(2, $data['activeInterns']);
        $this->assertSame(2, $data['waitingCount']);
        $this->assertSame(1, $data['openConsultCount']);

        $byMentor = [];
        foreach ($data['mentorRows'] as $row) {
            $byMentor[$row['mentor']->name] = [$row['interns'], $row['waiting']];
        }
        $this->assertSame(['Suzuki Yuki' => [1, 1], 'Tanaka Hiroshi' => [2, 1]], $byMentor);
    }

    /**
     * @return void
     */
    public function testOpenConsultsPutUrgentFirst(): void
    {
        $report = $this->reports->get(4);
        $report->consult_body = 'Small question';
        $report->consult_priority = 'low';
        $this->reports->saveOrFail($report);

        $ids = $this->reports->find('openConsults')->all()->extract('id')->toList();

        $this->assertSame([2, 4], $ids, 'urgent (2) before low (4)');
    }
}
