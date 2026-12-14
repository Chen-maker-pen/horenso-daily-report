<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\User;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Users Model
 *
 * @property \Cake\ORM\Association\BelongsTo<\App\Model\Table\UsersTable> $Mentors
 * @property \Cake\ORM\Association\HasMany<\App\Model\Table\UsersTable> $Interns
 * @property \Cake\ORM\Association\HasMany<\App\Model\Table\DailyReportsTable> $DailyReports
 * @method \App\Model\Entity\User newEmptyEntity()
 * @method \App\Model\Entity\User newEntity(array<string, mixed> $data, array<string, mixed> $options = [])
 * @method \App\Model\Entity\User get(mixed $primaryKey, array<string, mixed>|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\User patchEntity(\Cake\Datasource\EntityInterface $entity, array<string, mixed> $data, array<string, mixed> $options = [])
 * @method \App\Model\Entity\User|false save(\Cake\Datasource\EntityInterface $entity, array<string, mixed> $options = [])
 * @method \App\Model\Entity\User saveOrFail(\Cake\Datasource\EntityInterface $entity, array<string, mixed> $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class UsersTable extends Table
{
    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('users');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        // Self-referencing associations: an intern belongs to a mentor,
        // and a mentor has many interns. Both live in the same table.
        $this->belongsTo('Mentors', [
            'foreignKey' => 'mentor_id',
            'className' => 'Users',
        ]);
        $this->hasMany('Interns', [
            'foreignKey' => 'mentor_id',
            'className' => 'Users',
        ]);
        $this->hasMany('DailyReports', [
            'foreignKey' => 'user_id',
        ]);
    }

    /**
     * Default validation rules: checks on single fields, no database access.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('name')
            ->maxLength('name', 100)
            ->requirePresence('name', 'create')
            ->notEmptyString('name', __('Please enter a name.'));

        $validator
            ->email('email', false, __('Please enter a valid email address.'))
            ->maxLength('email', 255)
            ->requirePresence('email', 'create')
            ->notEmptyString('email');

        $validator
            ->scalar('password')
            ->requirePresence('password', 'create')
            ->notEmptyString('password', __('Please enter a password.'), 'create')
            // On edit an empty password means "keep the current one".
            ->allowEmptyString('password', null, 'update')
            ->minLength('password', 8, __('Password must be at least 8 characters.'));

        $validator
            ->inList('role', User::ROLES, __('Please choose a valid role.'))
            ->notEmptyString('role');

        $validator
            ->integer('mentor_id')
            ->allowEmptyString('mentor_id');

        $validator
            ->inList('locale', User::LOCALES)
            ->notEmptyString('locale');

        $validator
            ->boolean('active');

        return $validator;
    }

    /**
     * Application rules: checks that need the database.
     *
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add(
            $rules->isUnique(['email'], __('This email is already registered.')),
            ['errorField' => 'email'],
        );
        $rules->add($rules->existsIn(['mentor_id'], 'Mentors'), ['errorField' => 'mentor_id']);

        // Only interns have a mentor, and that mentor must have the mentor role.
        $rules->add(function (User $user): bool|string {
            if ($user->mentor_id === null) {
                return true;
            }
            if ($user->role !== User::ROLE_INTERN) {
                return __('Only interns can be assigned a mentor.');
            }
            $isMentor = $this->exists(['id' => $user->mentor_id, 'role' => User::ROLE_MENTOR]);

            return $isMentor ?: __('The selected user is not a mentor.');
        }, 'validMentor', ['errorField' => 'mentor_id']);

        return $rules;
    }

    /**
     * Finder used by the login form: only active users can log in.
     *
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\User> $query Query.
     * @return \Cake\ORM\Query\SelectQuery<\App\Model\Entity\User>
     */
    public function findActive(SelectQuery $query): SelectQuery
    {
        return $query->where([$this->aliasField('active') => true]);
    }

    /**
     * Finder for the mentor dropdown in the admin form.
     *
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\User> $query Query.
     * @return \Cake\ORM\Query\SelectQuery<\App\Model\Entity\User>
     */
    public function findMentors(SelectQuery $query): SelectQuery
    {
        return $query
            ->find('active')
            ->where([$this->aliasField('role') => User::ROLE_MENTOR])
            ->orderBy([$this->aliasField('name') => 'ASC']);
    }
}
