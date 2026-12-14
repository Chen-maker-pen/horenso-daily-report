<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Controller\DailyReportsController;
use App\Test\TestCase\Traits\LoginTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(DailyReportsController::class)]
class DailyReportsControllerTest extends TestCase
{
    use IntegrationTestTrait;
    use LoginTrait;

    /**
     * @var array<string>
     */
    protected array $fixtures = ['app.Users', 'app.DailyReports', 'app.Comments'];

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableCsrfToken();
        $this->enableSecurityToken();
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'report_date' => '2026-12-10',
            'report_body' => 'Implemented the report form',
            'work_hours' => '7.5',
            'condition_score' => '4',
            'update_body' => '',
            'consult_body' => 'Is my policy test enough?',
            'consult_priority' => 'normal',
            'tomorrow_plan' => 'Write controller tests',
        ];
    }

    /**
     * @return void
     */
    public function testInternSeesOnlyOwnReports(): void
    {
        $this->loginAs(4);
        $this->get('/daily-reports');

        $this->assertResponseOk();
        $this->assertResponseContains('Draft about migrations');
        $this->assertResponseNotContains('Fixed pagination bug');
    }

    /**
     * @return void
     */
    public function testMentorListHidesDraftsAndOtherInterns(): void
    {
        $this->loginAs(2);
        $this->get('/daily-reports');

        $this->assertResponseOk();
        $this->assertResponseContains('Built the login page');
        $this->assertResponseNotContains('Draft about migrations');
        $this->assertResponseNotContains('Fixed pagination bug');
    }

    /**
     * @return void
     */
    public function testSearchByStatus(): void
    {
        $this->loginAs(1);
        $this->get('/daily-reports?status=reviewed');

        $this->assertResponseContains('Read the ORM guide');
        $this->assertResponseNotContains('Built the login page');
    }

    /**
     * @return void
     */
    public function testInternCanSaveDraft(): void
    {
        $this->loginAs(4);
        $this->post('/daily-reports/add', $this->formData() + ['intent' => 'draft']);

        $report = $this->getTableLocator()->get('DailyReports')
            ->find()->where(['report_date' => '2026-12-10'])->firstOrFail();
        $this->assertRedirect(['controller' => 'DailyReports', 'action' => 'view', $report->id]);
        $this->assertSame('draft', $report->status);
        $this->assertSame(4, $report->user_id);
        $this->assertNull($report->submitted_at);
    }

    /**
     * @return void
     */
    public function testInternCanSubmitAndCannotForgeOwnerOrStatus(): void
    {
        $this->loginAs(4);
        $this->post('/daily-reports/add', $this->formData() + [
            'intent' => 'submit',
            'user_id' => 5,
            'status' => 'reviewed',
        ]);

        $report = $this->getTableLocator()->get('DailyReports')
            ->find()->where(['report_date' => '2026-12-10'])->firstOrFail();
        $this->assertSame(4, $report->user_id);
        $this->assertSame('submitted', $report->status);
        $this->assertNotNull($report->submitted_at);
    }

    /**
     * @return void
     */
    public function testDuplicateDateShowsError(): void
    {
        $this->loginAs(4);
        $this->post('/daily-reports/add', ['report_date' => '2026-12-01'] + $this->formData());

        $this->assertResponseOk();
        $this->assertResponseContains('You already have a report for this date.');
    }

    /**
     * @return void
     */
    public function testMentorCannotWriteReports(): void
    {
        $this->loginAs(2);
        $this->get('/daily-reports/add');

        $this->assertResponseCode(403);
    }

    /**
     * @return void
     */
    public function testMentorCanViewOwnInternsSubmittedReport(): void
    {
        $this->loginAs(2);
        $this->get('/daily-reports/view/2');

        $this->assertResponseOk();
        $this->assertResponseContains('How do I test policies?');
    }

    /**
     * @return void
     */
    public function testOtherMentorCannotViewReport(): void
    {
        $this->loginAs(3);
        $this->get('/daily-reports/view/2');

        $this->assertResponseCode(403);
    }

    /**
     * @return void
     */
    public function testReviewedReportCannotBeEdited(): void
    {
        $this->loginAs(4);
        $this->get('/daily-reports/edit/3');

        $this->assertResponseCode(403);
    }

    /**
     * @return void
     */
    public function testSubmitDraftFromViewPage(): void
    {
        $this->loginAs(4);
        $this->post('/daily-reports/submit/1');

        $this->assertRedirect(['controller' => 'DailyReports', 'action' => 'view', 1]);
        $this->assertSame('submitted', $this->getTableLocator()->get('DailyReports')->get(1)->status);
    }

    /**
     * @return void
     */
    public function testDeleteDraftOnly(): void
    {
        $this->loginAs(4);
        $this->post('/daily-reports/delete/1');
        $this->assertRedirect(['controller' => 'DailyReports', 'action' => 'index']);

        $this->post('/daily-reports/delete/2');
        $this->assertResponseCode(403);

        $remaining = $this->getTableLocator()->get('DailyReports')->find()->all()->extract('id')->toList();
        $this->assertNotContains(1, $remaining);
        $this->assertContains(2, $remaining);
    }
}
