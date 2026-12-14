<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Entity\User;
use App\Model\Table\UsersTable;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(UsersTable::class)]
#[CoversClass(User::class)]
class UsersTableTest extends TestCase
{
    /**
     * @var array<string>
     */
    protected array $fixtures = ['app.Users'];

    protected UsersTable $Users;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->Users = $this->getTableLocator()->get('Users');
    }

    /**
     * @param array<string, mixed> $overrides Field overrides.
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'New Intern',
            'email' => 'new@example.com',
            'password' => 'password123',
            'role' => 'intern',
            'mentor_id' => 2,
            'locale' => 'en',
        ];
    }

    /**
     * @return void
     */
    public function testValidUserIsSavedWithHashedPassword(): void
    {
        $user = $this->Users->newEntity($this->validData(), [
            'accessibleFields' => ['role' => true, 'mentor_id' => true],
        ]);

        $this->assertNotFalse($this->Users->save($user));
        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(password_verify('password123', $user->password));
    }

    /**
     * @return void
     */
    public function testPasswordMustBeAtLeastEightCharacters(): void
    {
        $user = $this->Users->newEntity($this->validData(['password' => 'short']));

        $this->assertArrayHasKey('minLength', $user->getError('password'));
    }

    /**
     * @return void
     */
    public function testInvalidEmailAndRoleAreRejected(): void
    {
        $user = $this->Users->newEntity(
            $this->validData(['email' => 'not-an-email', 'role' => 'boss']),
            ['accessibleFields' => ['role' => true]],
        );

        $this->assertNotEmpty($user->getError('email'));
        $this->assertArrayHasKey('inList', $user->getError('role'));
    }

    /**
     * @return void
     */
    public function testRoleIsNotMassAssignableByDefault(): void
    {
        // A normal form cannot sneak in role=admin.
        $user = $this->Users->newEntity($this->validData(['role' => 'admin']));

        $this->assertNull($user->role);
    }

    /**
     * @return void
     */
    public function testEmailMustBeUnique(): void
    {
        $user = $this->Users->newEntity($this->validData(['email' => 'aung@example.com']), [
            'accessibleFields' => ['role' => true, 'mentor_id' => true],
        ]);

        $this->assertFalse($this->Users->save($user));
        $this->assertArrayHasKey('_isUnique', $user->getError('email'));
    }

    /**
     * @return void
     */
    public function testMentorMustHaveMentorRole(): void
    {
        // User 4 is an intern, not a mentor.
        $user = $this->Users->newEntity($this->validData(['mentor_id' => 4]), [
            'accessibleFields' => ['role' => true, 'mentor_id' => true],
        ]);

        $this->assertFalse($this->Users->save($user));
        $this->assertArrayHasKey('validMentor', $user->getError('mentor_id'));
    }

    /**
     * @return void
     */
    public function testOnlyInternsCanHaveAMentor(): void
    {
        $user = $this->Users->newEntity($this->validData(['role' => 'mentor', 'mentor_id' => 2]), [
            'accessibleFields' => ['role' => true, 'mentor_id' => true],
        ]);

        $this->assertFalse($this->Users->save($user));
        $this->assertArrayHasKey('validMentor', $user->getError('mentor_id'));
    }

    /**
     * @return void
     */
    public function testFindActiveSkipsInactiveUsers(): void
    {
        $ids = $this->Users->find('active')->all()->extract('id')->toList();

        $this->assertNotContains(6, $ids);
        $this->assertCount(5, $ids);
    }

    /**
     * @return void
     */
    public function testFindMentorsReturnsOnlyMentors(): void
    {
        $names = $this->Users->find('mentors')->all()->extract('name')->toList();

        $this->assertSame(['Suzuki Yuki', 'Tanaka Hiroshi'], $names);
    }
}
