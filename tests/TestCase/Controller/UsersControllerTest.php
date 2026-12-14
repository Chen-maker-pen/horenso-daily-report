<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Controller\UsersController;
use App\Test\TestCase\Traits\LoginTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Integration tests: real HTTP requests through the middleware stack.
 */
#[CoversClass(UsersController::class)]
class UsersControllerTest extends TestCase
{
    use IntegrationTestTrait;
    use LoginTrait;

    /**
     * @var array<string>
     */
    protected array $fixtures = ['app.Users'];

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
    public function testGuestIsRedirectedToLogin(): void
    {
        $this->get('/users');

        $this->assertRedirectContains('/users/login?redirect=%2Fusers');
    }

    /**
     * @return void
     */
    public function testLoginPageIsPublic(): void
    {
        $this->get('/users/login');

        $this->assertResponseOk();
        $this->assertResponseContains('name="email"');
    }

    /**
     * @return void
     */
    public function testLoginWithCorrectPassword(): void
    {
        $this->post('/users/login', ['email' => 'aung@example.com', 'password' => 'password123']);

        $this->assertRedirect('/');
        $this->assertSession(4, 'Auth.id');
    }

    /**
     * @return void
     */
    public function testLoginWithWrongPasswordFails(): void
    {
        $this->post('/users/login', ['email' => 'aung@example.com', 'password' => 'wrong-password']);

        $this->assertResponseOk();
        $this->assertResponseContains('Invalid email or password.');
        $this->assertSessionNotHasKey('Auth');
    }

    /**
     * @return void
     */
    public function testInactiveUserCannotLogin(): void
    {
        $this->post('/users/login', ['email' => 'old@example.com', 'password' => 'password123']);

        $this->assertSessionNotHasKey('Auth');
    }

    /**
     * @return void
     */
    public function testLogout(): void
    {
        $this->loginAs(4);
        $this->post('/users/logout');

        $this->assertRedirect('/users/login');
        $this->assertSessionNotHasKey('Auth');
    }

    /**
     * @return void
     */
    public function testInternCannotOpenUserList(): void
    {
        $this->loginAs(4);
        $this->get('/users');

        $this->assertResponseCode(403);
    }

    /**
     * @return void
     */
    public function testMentorSeesOnlyOwnInterns(): void
    {
        $this->loginAs(2);
        $this->get('/users');

        $this->assertResponseOk();
        $this->assertResponseContains('Aung Ko');
        $this->assertResponseNotContains('Yamada Kenji');
    }

    /**
     * @return void
     */
    public function testAdminCanSearchUsers(): void
    {
        $this->loginAs(1);
        $this->get('/users?q=suzuki');

        $this->assertResponseOk();
        $this->assertResponseContains('Suzuki Yuki');
        $this->assertResponseNotContains('Tanaka Hiroshi');
    }

    /**
     * @return void
     */
    public function testAdminCanCreateIntern(): void
    {
        $this->loginAs(1);
        $this->post('/users/add', [
            'name' => 'Lin Htet',
            'email' => 'lin@example.com',
            'password' => 'password123',
            'role' => 'intern',
            'mentor_id' => 3,
            'locale' => 'ja',
            'active' => 1,
        ]);

        $this->assertRedirect(['controller' => 'Users', 'action' => 'index']);
        $user = $this->getTableLocator()->get('Users')->findByEmail('lin@example.com')->firstOrFail();
        $this->assertSame('intern', $user->role);
        $this->assertSame(3, $user->mentor_id);
    }

    /**
     * @return void
     */
    public function testMentorCannotCreateUsers(): void
    {
        $this->loginAs(2);
        $this->post('/users/add', ['name' => 'Hacker', 'email' => 'h@example.com', 'password' => 'password123']);

        $this->assertResponseCode(403);
    }

    /**
     * @return void
     */
    public function testEditWithEmptyPasswordKeepsOldPassword(): void
    {
        $users = $this->getTableLocator()->get('Users');
        $before = $users->get(4)->password;

        $this->loginAs(1);
        $this->put('/users/edit/4', ['name' => 'Aung Ko Ko', 'password' => '']);

        $this->assertRedirect(['controller' => 'Users', 'action' => 'view', 4]);
        $after = $users->get(4);
        $this->assertSame('Aung Ko Ko', $after->name);
        $this->assertSame($before, $after->password);
    }

    /**
     * @return void
     */
    public function testAdminCanDeactivateIntern(): void
    {
        $this->loginAs(1);
        $this->post('/users/toggle-active/4');

        $this->assertRedirect(['controller' => 'Users', 'action' => 'index']);
        $this->assertFalse($this->getTableLocator()->get('Users')->get(4)->active);
    }

    /**
     * @return void
     */
    public function testAdminCannotDeactivateThemselves(): void
    {
        $this->loginAs(1);
        $this->post('/users/toggle-active/1');

        $this->assertResponseCode(403);
    }
}
