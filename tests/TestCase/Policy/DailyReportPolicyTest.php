<?php
declare(strict_types=1);

namespace App\Test\TestCase\Policy;

use App\Model\Entity\DailyReport;
use App\Model\Entity\User;
use App\Policy\DailyReportPolicy;
use App\Policy\DailyReportsTablePolicy;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(DailyReportPolicy::class)]
#[CoversClass(DailyReportsTablePolicy::class)]
class DailyReportPolicyTest extends TestCase
{
    /**
     * @var array<string>
     */
    protected array $fixtures = ['app.Users', 'app.DailyReports', 'app.Comments'];

    private DailyReportPolicy $policy;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new DailyReportPolicy();
    }

    /**
     * @param int $id User id from UsersFixture.
     * @return \App\Model\Entity\User
     */
    private function user(int $id): User
    {
        return $this->getTableLocator()->get('Users')->get($id);
    }

    /**
     * @param int $id Report id from DailyReportsFixture.
     * @return \App\Model\Entity\DailyReport
     */
    private function report(int $id): DailyReport
    {
        return $this->getTableLocator()->get('DailyReports')->get($id, contain: ['Users']);
    }

    /**
     * @return void
     */
    public function testOnlyInternsCanWriteReports(): void
    {
        $this->assertTrue($this->policy->canAdd($this->user(4), new DailyReport()));
        $this->assertFalse($this->policy->canAdd($this->user(2), new DailyReport()));
        $this->assertFalse($this->policy->canAdd($this->user(1), new DailyReport()));
    }

    /**
     * @return void
     */
    public function testDraftsArePrivate(): void
    {
        $draft = $this->report(1); // intern 4's draft

        $this->assertTrue($this->policy->canView($this->user(4), $draft));
        $this->assertFalse($this->policy->canView($this->user(2), $draft), 'own mentor cannot see a draft');
        $this->assertFalse($this->policy->canView($this->user(1), $draft), 'admin cannot see a draft');
    }

    /**
     * @return void
     */
    public function testSubmittedReportVisibility(): void
    {
        $submitted = $this->report(2); // intern 4, mentor 2

        $this->assertTrue($this->policy->canView($this->user(2), $submitted), 'own mentor');
        $this->assertTrue($this->policy->canView($this->user(1), $submitted), 'admin');
        $this->assertFalse($this->policy->canView($this->user(3), $submitted), 'other mentor');
        $this->assertFalse($this->policy->canView($this->user(5), $submitted), 'other intern');
    }

    /**
     * @return void
     */
    public function testEditSubmitDeleteRules(): void
    {
        $intern = $this->user(4);

        $this->assertTrue($this->policy->canEdit($intern, $this->report(1)), 'draft');
        $this->assertTrue($this->policy->canEdit($intern, $this->report(2)), 'submitted');
        $this->assertFalse($this->policy->canEdit($intern, $this->report(3)), 'reviewed is locked');
        $this->assertFalse($this->policy->canEdit($this->user(2), $this->report(2)), 'mentor cannot edit');

        $this->assertTrue($this->policy->canSubmit($intern, $this->report(1)));
        $this->assertFalse($this->policy->canSubmit($intern, $this->report(2)), 'already submitted');

        $this->assertTrue($this->policy->canDelete($intern, $this->report(1)));
        $this->assertFalse($this->policy->canDelete($intern, $this->report(2)), 'only drafts');
        $this->assertFalse($this->policy->canDelete($this->user(5), $this->report(1)), 'not the owner');
    }

    /**
     * @return void
     */
    public function testOnlyOwnMentorReviewsSubmittedReports(): void
    {
        $this->assertTrue($this->policy->canReview($this->user(2), $this->report(2)));
        $this->assertFalse($this->policy->canReview($this->user(3), $this->report(2)), 'other mentor');
        $this->assertFalse($this->policy->canReview($this->user(1), $this->report(2)), 'admin');
        $this->assertFalse($this->policy->canReview($this->user(4), $this->report(2)), 'author');
        $this->assertFalse($this->policy->canReview($this->user(2), $this->report(3)), 'already reviewed');
    }

    /**
     * @return void
     */
    public function testResolveConsultRules(): void
    {
        $this->assertTrue($this->policy->canResolveConsult($this->user(2), $this->report(2)));
        $this->assertFalse($this->policy->canResolveConsult($this->user(4), $this->report(2)), 'author');
        $this->assertFalse($this->policy->canResolveConsult($this->user(2), $this->report(3)), 'no consult');
    }

    /**
     * @return void
     */
    public function testCommentRules(): void
    {
        $this->assertTrue($this->policy->canComment($this->user(4), $this->report(2)), 'author');
        $this->assertTrue($this->policy->canComment($this->user(2), $this->report(2)), 'own mentor');
        $this->assertTrue($this->policy->canComment($this->user(1), $this->report(2)), 'admin');
        $this->assertFalse($this->policy->canComment($this->user(3), $this->report(2)), 'other mentor');
        $this->assertFalse($this->policy->canComment($this->user(4), $this->report(1)), 'draft');
    }

    /**
     * @return void
     */
    public function testIndexScopeByRole(): void
    {
        $scope = new DailyReportsTablePolicy();
        $table = $this->getTableLocator()->get('DailyReports');
        $ids = fn(int $userId): array => $scope
            ->scopeIndex($this->user($userId), $table->find()->contain(['Users']))
            ->orderBy(['DailyReports.id' => 'ASC'])
            ->all()->extract('id')->toList();

        $this->assertSame([1, 2, 3], $ids(4), 'intern: own reports incl. draft');
        $this->assertSame([2, 3], $ids(2), 'mentor 2: intern 4 without draft');
        $this->assertSame([4], $ids(3), 'mentor 3: intern 5 without draft');
        $this->assertSame([2, 3, 4], $ids(1), 'admin: all without drafts');
    }
}
