<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Model\Entity\DailyReport;
use App\Model\Table\CommentsTable;
use App\Model\Table\DailyReportsTable;
use App\Service\ReportReviewService;
use Cake\TestSuite\TestCase;
use DomainException;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ReportReviewService::class)]
class ReportReviewServiceTest extends TestCase
{
    /**
     * @var array<string>
     */
    protected array $fixtures = ['app.Users', 'app.DailyReports', 'app.Comments'];

    private DailyReportsTable $reports;
    private CommentsTable $comments;
    private ReportReviewService $service;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->reports = $this->getTableLocator()->get('DailyReports');
        $this->comments = $this->getTableLocator()->get('Comments');
        $this->service = new ReportReviewService($this->reports, $this->comments);
    }

    /**
     * @return void
     */
    public function testApproveSetsReviewerAndTime(): void
    {
        $mentor = $this->getTableLocator()->get('Users')->get(2);
        $report = $this->reports->get(2);

        $this->assertTrue($this->service->approve($report, $mentor));

        $saved = $this->reports->get(2);
        $this->assertSame(DailyReport::STATUS_REVIEWED, $saved->status);
        $this->assertSame(2, $saved->reviewed_by);
        $this->assertNotNull($saved->reviewed_at);
    }

    /**
     * @return void
     */
    public function testApproveWithCommentSavesComment(): void
    {
        $mentor = $this->getTableLocator()->get('Users')->get(2);

        $this->service->approve($this->reports->get(2), $mentor, 'Good job');

        $this->assertSame(1, $this->comments->find()->where(['daily_report_id' => 2, 'user_id' => 2])->count());
    }

    /**
     * @return void
     */
    public function testRequestRevisionNeedsAComment(): void
    {
        $mentor = $this->getTableLocator()->get('Users')->get(2);

        $this->expectException(DomainException::class);
        $this->service->requestRevision($this->reports->get(2), $mentor, '   ');
    }

    /**
     * @return void
     */
    public function testRequestRevisionChangesStatusAndAddsComment(): void
    {
        $mentor = $this->getTableLocator()->get('Users')->get(2);

        $this->assertTrue($this->service->requestRevision($this->reports->get(2), $mentor, 'Add test results'));

        $this->assertSame(DailyReport::STATUS_NEEDS_REVISION, $this->reports->get(2)->status);
        $this->assertSame(
            'Add test results',
            $this->comments->find()->where(['daily_report_id' => 2, 'user_id' => 2])->firstOrFail()->body,
        );
    }

    /**
     * @return void
     */
    public function testOnlySubmittedReportsCanBeReviewed(): void
    {
        $mentor = $this->getTableLocator()->get('Users')->get(2);

        $this->expectException(DomainException::class);
        $this->service->approve($this->reports->get(1), $mentor); // draft
    }

    /**
     * If the comment cannot be saved, the status change is rolled back.
     *
     * @return void
     */
    public function testTransactionRollsBackWhenCommentFails(): void
    {
        $mentor = $this->getTableLocator()->get('Users')->get(2);
        $tooLong = str_repeat('a', 2001);

        $this->assertFalse($this->service->requestRevision($this->reports->get(2), $mentor, $tooLong));
        $this->assertSame(DailyReport::STATUS_SUBMITTED, $this->reports->get(2)->status);
    }

    /**
     * @return void
     */
    public function testResolveConsult(): void
    {
        $this->assertTrue($this->service->resolveConsult($this->reports->get(2)));
        $this->assertTrue($this->reports->get(2)->consult_resolved);

        $this->expectException(DomainException::class);
        $this->service->resolveConsult($this->reports->get(4)); // no consult
    }

    /**
     * @return void
     */
    public function testResubmitClearsOldReview(): void
    {
        $mentor = $this->getTableLocator()->get('Users')->get(2);
        $report = $this->reports->get(2);
        $this->service->requestRevision($report, $mentor, 'Fix it');

        $report = $this->reports->get(2);
        $report->markSubmitted();
        $this->reports->saveOrFail($report);

        $this->assertNull($this->reports->get(2)->reviewed_by);
    }
}
