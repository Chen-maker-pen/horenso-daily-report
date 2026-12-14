<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Controller\CommentsController;
use App\Controller\DailyReportsController;
use App\Test\TestCase\Traits\LoginTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The review workflow through real HTTP requests.
 */
#[CoversClass(DailyReportsController::class)]
#[CoversClass(CommentsController::class)]
class ReviewAndCommentsTest extends TestCase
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
     * @return void
     */
    public function testMentorSeesReviewPanel(): void
    {
        $this->loginAs(2);
        $this->get('/daily-reports/view/2');

        $this->assertResponseOk();
        $this->assertResponseContains('Mentor review');
        $this->assertResponseContains('Mark consult as resolved');
    }

    /**
     * @return void
     */
    public function testInternDoesNotSeeReviewPanel(): void
    {
        $this->loginAs(4);
        $this->get('/daily-reports/view/2');

        $this->assertResponseOk();
        $this->assertResponseNotContains('Mentor review');
    }

    /**
     * @return void
     */
    public function testMentorApproves(): void
    {
        $this->loginAs(2);
        $this->post('/daily-reports/review/2', ['decision' => 'approve', 'comment' => 'Well done']);

        $this->assertRedirect(['controller' => 'DailyReports', 'action' => 'view', 2]);
        $this->assertFlashMessage('The report has been marked as reviewed.');
        $this->assertSame('reviewed', $this->getTableLocator()->get('DailyReports')->get(2)->status);
    }

    /**
     * @return void
     */
    public function testSendBackWithoutCommentShowsError(): void
    {
        $this->loginAs(2);
        $this->post('/daily-reports/review/2', ['decision' => 'revise', 'comment' => '']);

        $this->assertFlashMessage('Please explain what needs to be revised.');
        $this->assertSame('submitted', $this->getTableLocator()->get('DailyReports')->get(2)->status);
    }

    /**
     * @return void
     */
    public function testOtherMentorCannotReview(): void
    {
        $this->loginAs(3);
        $this->post('/daily-reports/review/2', ['decision' => 'approve']);

        $this->assertResponseCode(403);
    }

    /**
     * @return void
     */
    public function testMentorResolvesConsult(): void
    {
        $this->loginAs(2);
        $this->post('/daily-reports/resolve-consult/2');

        $this->assertRedirect(['controller' => 'DailyReports', 'action' => 'view', 2]);
        $this->assertTrue($this->getTableLocator()->get('DailyReports')->get(2)->consult_resolved);
    }

    /**
     * @return void
     */
    public function testInternCommentsOnOwnReport(): void
    {
        $this->loginAs(4);
        $this->post('/comments/add/2', ['body' => 'I found the answer myself.', 'user_id' => 2]);

        $this->assertRedirectContains('/daily-reports/view/2');
        $comment = $this->getTableLocator()->get('Comments')
            ->find()->where(['body' => 'I found the answer myself.'])->firstOrFail();
        $this->assertSame(4, $comment->user_id, 'author comes from the session, not the form');
    }

    /**
     * @return void
     */
    public function testEmptyCommentIsRejected(): void
    {
        $this->loginAs(4);
        $this->post('/comments/add/2', ['body' => '   ']);

        $this->assertFlashMessage('Please write a comment.');
        $this->assertSame(2, $this->getTableLocator()->get('Comments')->find()->count());
    }

    /**
     * @return void
     */
    public function testCannotCommentOnSomeoneElsesReport(): void
    {
        $this->loginAs(5);
        $this->post('/comments/add/2', ['body' => 'Hello']);

        $this->assertResponseCode(403);
    }

    /**
     * @return void
     */
    public function testCommentsAreShownOnReport(): void
    {
        $this->loginAs(4);
        $this->get('/daily-reports/view/3');

        $this->assertResponseContains('Nice summary of the ORM guide.');
    }

    /**
     * @return void
     */
    public function testDeleteOwnRecentComment(): void
    {
        $this->loginAs(4);
        $this->post('/comments/delete/2');

        $this->assertRedirectContains('/daily-reports/view/2');
        $this->assertSame(1, $this->getTableLocator()->get('Comments')->find()->count());
    }
}
