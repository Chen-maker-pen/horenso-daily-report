<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\User;
use Cake\Event\EventInterface;
use Cake\Http\Response;

/**
 * Users Controller
 *
 * Login / logout for everyone, user management for admins.
 * Every action asks a policy before doing anything (see src/Policy/).
 *
 * @property \App\Model\Table\UsersTable $Users
 */
class UsersController extends AppController
{
    /**
     * Fields an admin may set through the form. `role`, `mentor_id` and
     * `active` are protected in the entity, so they are opened up here only.
     *
     * @var array<string, bool>
     */
    private const ADMIN_ACCESSIBLE = [
        'role' => true,
        'mentor_id' => true,
        'active' => true,
    ];

    /**
     * @param \Cake\Event\EventInterface<\Cake\Controller\Controller> $event Event.
     * @return void
     */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        // The login page must be reachable without being logged in.
        $this->Authentication->allowUnauthenticated(['login']);
    }

    /**
     * Login form. The Authentication middleware has already checked the
     * email and password by the time this action runs.
     *
     * @return \Cake\Http\Response|null
     */
    public function login(): ?Response
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['get', 'post']);

        $result = $this->Authentication->getResult();
        if ($result !== null && $result->isValid()) {
            $target = $this->Authentication->getLoginRedirect() ?? '/';

            return $this->redirect($target);
        }

        if ($this->request->is('post')) {
            $this->Flash->error(__('Invalid email or password.'));
        }

        return null;
    }

    /**
     * @return \Cake\Http\Response|null
     */
    public function logout(): ?Response
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post']);

        $this->Authentication->logout();
        $this->Flash->success(__('You have been logged out.'));

        return $this->redirect(['action' => 'login']);
    }

    /**
     * User list with search, role filter and pagination.
     * Admins see everyone; mentors see only their own interns (policy scope).
     *
     * @return void
     */
    public function index(): void
    {
        $this->Authorization->authorize($this->Users, 'index');

        $query = $this->Authorization->applyScope(
            $this->Users->find()->contain(['Mentors']),
            'index',
        );

        $keyword = trim((string)$this->request->getQuery('q', ''));
        if ($keyword !== '') {
            $query->where([
                'OR' => [
                    'Users.name LIKE' => '%' . $keyword . '%',
                    'Users.email LIKE' => '%' . $keyword . '%',
                ],
            ]);
        }

        $role = (string)$this->request->getQuery('role', '');
        if (in_array($role, User::ROLES, true)) {
            $query->where(['Users.role' => $role]);
        }

        $users = $this->paginate($query, [
            'limit' => 20,
            'sortableFields' => ['name', 'email', 'role', 'created'],
            'order' => ['Users.name' => 'ASC'],
        ]);

        $this->set(compact('users', 'keyword', 'role'));
    }

    /**
     * @param string|null $id User id.
     * @return void
     */
    public function view(?string $id = null): void
    {
        $user = $this->Users->get($id, contain: ['Mentors', 'Interns']);
        $this->Authorization->authorize($user);

        $this->set(compact('user'));
    }

    /**
     * @return \Cake\Http\Response|null
     */
    public function add(): ?Response
    {
        $user = $this->Users->newEmptyEntity();
        $this->Authorization->authorize($user);

        if ($this->request->is('post')) {
            $user = $this->Users->patchEntity($user, $this->request->getData(), [
                'accessibleFields' => self::ADMIN_ACCESSIBLE,
            ]);
            if ($this->Users->save($user)) {
                $this->Flash->success(__('The user has been created.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The user could not be saved. Please check the form.'));
        }

        $this->setFormOptions();
        $this->set(compact('user'));

        return null;
    }

    /**
     * @param string|null $id User id.
     * @return \Cake\Http\Response|null
     */
    public function edit(?string $id = null): ?Response
    {
        $user = $this->Users->get($id);
        $this->Authorization->authorize($user);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            // An empty password field means "keep the current password".
            if (($data['password'] ?? '') === '') {
                unset($data['password']);
            }
            $user = $this->Users->patchEntity($user, $data, [
                'accessibleFields' => self::ADMIN_ACCESSIBLE,
            ]);
            if ($this->Users->save($user)) {
                $this->Flash->success(__('The user has been updated.'));

                return $this->redirect(['action' => 'view', $user->id]);
            }
            $this->Flash->error(__('The user could not be saved. Please check the form.'));
        }

        $this->setFormOptions();
        $this->set(compact('user'));

        return null;
    }

    /**
     * Activate / deactivate a user. Users are never hard-deleted, so their
     * reports and comments stay in the history.
     *
     * @param string|null $id User id.
     * @return \Cake\Http\Response|null
     */
    public function toggleActive(?string $id = null): ?Response
    {
        $this->request->allowMethod(['post']);
        $user = $this->Users->get($id);
        $this->Authorization->authorize($user);

        $user->active = !$user->active;
        if ($this->Users->save($user)) {
            $this->Flash->success($user->active
                ? __('{0} has been activated.', $user->name)
                : __('{0} has been deactivated.', $user->name));
        } else {
            $this->Flash->error(__('The user could not be updated.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Dropdown options shared by the add and edit forms.
     *
     * @return void
     */
    private function setFormOptions(): void
    {
        $mentors = $this->Users->find('mentors')->find('list')->all();
        $roles = [
            User::ROLE_ADMIN => __('Admin'),
            User::ROLE_MENTOR => __('Mentor'),
            User::ROLE_INTERN => __('Intern'),
        ];
        $locales = ['en' => 'English', 'ja' => '日本語'];

        $this->set(compact('mentors', 'roles', 'locales'));
    }
}
