<?php
declare(strict_types=1);

namespace App\Test\TestCase\Policy;

use App\Policy\CommentPolicy;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(CommentPolicy::class)]
class CommentPolicyTest extends TestCase
{
    /**
     * @var array<string>
     */
    protected array $fixtures = ['app.Users', 'app.DailyReports', 'app.Comments'];

    /**
     * @return void
     */
    public function testAuthorCanDeleteRecentCommentOnly(): void
    {
        $policy = new CommentPolicy();
        $users = $this->getTableLocator()->get('Users');
        $comments = $this->getTableLocator()->get('Comments');

        $this->assertTrue($policy->canDelete($users->get(4), $comments->get(2)), 'own, just posted');
        $this->assertFalse($policy->canDelete($users->get(2), $comments->get(2)), 'not the author');
        $this->assertFalse($policy->canDelete($users->get(2), $comments->get(1)), 'own, but too old');
    }
}
