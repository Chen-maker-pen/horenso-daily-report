<?php
declare(strict_types=1);

namespace App\Model\Entity;

use ArrayAccess;
use Authentication\IdentityInterface as AuthenticationIdentity;
use Authentication\PasswordHasher\DefaultPasswordHasher;
use Authorization\AuthorizationServiceInterface;
use Authorization\IdentityInterface as AuthorizationIdentity;
use Authorization\Policy\ResultInterface;
use Cake\ORM\Entity;
use RuntimeException;

/**
 * User Entity
 *
 * The entity is also the logged-in "identity": it implements both the
 * Authentication and Authorization identity interfaces, so controllers and
 * templates can call `$identity->isAdmin()` or `$identity->can('edit', $x)`.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string $role
 * @property int|null $mentor_id
 * @property string $locale
 * @property bool $active
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 *
 * @property \App\Model\Entity\User|null $mentor
 * @property array<\App\Model\Entity\User> $interns
 * @property array<\App\Model\Entity\DailyReport> $daily_reports
 */
class User extends Entity implements AuthenticationIdentity, AuthorizationIdentity
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_MENTOR = 'mentor';
    public const ROLE_INTERN = 'intern';

    public const ROLES = [self::ROLE_ADMIN, self::ROLE_MENTOR, self::ROLE_INTERN];

    public const LOCALES = ['en', 'ja'];

    /**
     * Authorization service, set by the Authorization middleware.
     *
     * @var \Authorization\AuthorizationServiceInterface|null
     */
    protected ?AuthorizationServiceInterface $authorization = null;

    /**
     * Fields that can be mass assigned using newEntity() or patchEntity().
     *
     * `role`, `mentor_id` and `active` are NOT mass assignable by default.
     * Only the admin form opts in to them explicitly (see UsersController),
     * so a normal user can never make themselves an admin by adding a field
     * to a request.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'name' => true,
        'email' => true,
        'password' => true,
        'locale' => true,
    ];

    /**
     * Fields that are excluded from JSON versions of the entity.
     *
     * @var array<string>
     */
    protected array $_hidden = [
        'password',
    ];

    /**
     * Hash the password every time it is set on the entity.
     *
     * Validation runs on the plain text before this setter, so rules such as
     * "at least 8 characters" still work.
     *
     * @param string $password Plain text password.
     * @return string
     */
    protected function _setPassword(string $password): string
    {
        return (new DefaultPasswordHasher())->hash($password);
    }

    /**
     * Translated role names, e.g. for dropdowns.
     *
     * @return array<string, string>
     */
    public static function roleLabels(): array
    {
        return [
            self::ROLE_ADMIN => __('Admin'),
            self::ROLE_MENTOR => __('Mentor'),
            self::ROLE_INTERN => __('Intern'),
        ];
    }

    /**
     * Translated name of this user's role.
     *
     * @return string
     */
    public function roleLabel(): string
    {
        return self::roleLabels()[$this->role] ?? $this->role;
    }

    /**
     * @return bool
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * @return bool
     */
    public function isMentor(): bool
    {
        return $this->role === self::ROLE_MENTOR;
    }

    /**
     * @return bool
     */
    public function isIntern(): bool
    {
        return $this->role === self::ROLE_INTERN;
    }

    /**
     * Authentication\IdentityInterface: the value used to identify the user.
     *
     * @return array<mixed>|string|int|null
     */
    public function getIdentifier(): array|string|int|null
    {
        return $this->id;
    }

    /**
     * Authentication / Authorization IdentityInterface: the original data.
     *
     * @return \ArrayAccess<string, mixed>|array<string, mixed>
     */
    public function getOriginalData(): ArrayAccess|array
    {
        return $this;
    }

    /**
     * @param \Authorization\AuthorizationServiceInterface $service Authorization service.
     * @return $this
     */
    public function setAuthorization(AuthorizationServiceInterface $service)
    {
        $this->authorization = $service;

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function can(string $action, mixed $resource, mixed ...$optionalArgs): bool
    {
        return $this->getAuthorization()->can($this, $action, $resource, ...$optionalArgs);
    }

    /**
     * @inheritDoc
     */
    public function canResult(string $action, mixed $resource, mixed ...$optionalArgs): ResultInterface
    {
        return $this->getAuthorization()->canResult($this, $action, $resource, ...$optionalArgs);
    }

    /**
     * @inheritDoc
     */
    public function applyScope(string $action, mixed $resource, mixed ...$optionalArgs): mixed
    {
        return $this->getAuthorization()->applyScope($this, $action, $resource, ...$optionalArgs);
    }

    /**
     * @return \Authorization\AuthorizationServiceInterface
     */
    protected function getAuthorization(): AuthorizationServiceInterface
    {
        if ($this->authorization === null) {
            throw new RuntimeException('Authorization service has not been set on this identity.');
        }

        return $this->authorization;
    }
}
