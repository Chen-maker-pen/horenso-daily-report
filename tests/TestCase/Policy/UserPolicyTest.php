<?php
declare(strict_types=1);

namespace App\Test\TestCase\Policy;

use App\Model\Entity\User;
use App\Policy\UserPolicy;
use App\Policy\UsersTablePolicy;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Policies are plain PHP classes, so they can be tested without HTTP.
 */
#[CoversClass(UserPolicy::class)]
#[CoversClass(UsersTablePolicy::class)]
class UserPolicyTest extends TestCase
{
    /**
     * @var array<string>
     */
    protected array $fixtures = ['app.Users'];

    private User $admin;
    private User $mentor;
    private User $otherMentor;
    private User $intern;
    private User $otherIntern;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->user(1, 'admin');
        $this->mentor = $this->user(2, 'mentor');
        $this->otherMentor = $this->user(3, 'mentor');
        $this->intern = $this->user(4, 'intern', 2);
        $this->otherIntern = $this->user(5, 'intern', 3);
    }

    /**
     * @param int $id Id.
     * @param string $role Role.
     * @param int|null $mentorId Mentor id.
     * @return \App\Model\Entity\User
     */
    private function user(int $id, string $role, ?int $mentorId = null): User
    {
        $user = new User();
        $user->patch(['id' => $id, 'role' => $role, 'mentor_id' => $mentorId], ['guard' => false]);

        return $user;
    }

    /**
     * @return void
     */
    public function testOnlyAdminCanAddAndEdit(): void
    {
        $policy = new UserPolicy();

        $this->assertTrue($policy->canAdd($this->admin, new User()));
        $this->assertFalse($policy->canAdd($this->mentor, new User()));
        $this->assertFalse($policy->canAdd($this->intern, new User()));

        $this->assertTrue($policy->canEdit($this->admin, $this->intern));
        $this->assertFalse($policy->canEdit($this->mentor, $this->intern));
        $this->assertFalse($policy->canEdit($this->intern, $this->intern));
    }

    /**
     * @return void
     */
    public function testViewRules(): void
    {
        $policy = new UserPolicy();

        $this->assertTrue($policy->canView($this->admin, $this->otherIntern), 'admin sees everyone');
        $this->assertTrue($policy->canView($this->intern, $this->intern), 'anyone sees themselves');
        $this->assertTrue($policy->canView($this->mentor, $this->intern), 'mentor sees own intern');
        $this->assertFalse($policy->canView($this->mentor, $this->otherIntern), 'mentor cannot see other interns');
        $this->assertFalse($policy->canView($this->intern, $this->otherIntern), 'intern cannot see other interns');
        $this->assertFalse($policy->canView($this->otherMentor, $this->intern));
    }

    /**
     * @return void
     */
    public function testAdminCannotDeactivateThemselves(): void
    {
        $policy = new UserPolicy();

        $this->assertTrue($policy->canToggleActive($this->admin, $this->intern));
        $this->assertFalse($policy->canToggleActive($this->admin, $this->admin));
        $this->assertFalse($policy->canToggleActive($this->mentor, $this->intern));
    }

    /**
     * @return void
     */
    public function testIndexScopeLimitsRowsByRole(): void
    {
        $policy = new UsersTablePolicy();
        $users = $this->getTableLocator()->get('Users');

        $this->assertTrue($policy->canIndex($this->admin, $users));
        $this->assertTrue($policy->canIndex($this->mentor, $users));
        $this->assertFalse($policy->canIndex($this->intern, $users));

        $adminRows = $policy->scopeIndex($this->admin, $users->find())->count();
        $mentorIds = $policy->scopeIndex($this->mentor, $users->find())->all()->extract('id')->toList();
        $internRows = $policy->scopeIndex($this->intern, $users->find())->count();

        $this->assertSame(6, $adminRows);
        $this->assertEqualsCanonicalizing([4, 6], $mentorIds);
        $this->assertSame(0, $internRows);
    }
}
