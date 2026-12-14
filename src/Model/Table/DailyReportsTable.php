<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\DailyReport;
use Cake\I18n\Date;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * DailyReports Model
 *
 * @property \Cake\ORM\Association\BelongsTo<\App\Model\Table\UsersTable> $Users
 * @property \Cake\ORM\Association\BelongsTo<\App\Model\Table\UsersTable> $Reviewers
 * @property \Cake\ORM\Association\HasMany<\App\Model\Table\CommentsTable> $Comments
 * @method \App\Model\Entity\DailyReport newEmptyEntity()
 * @method \App\Model\Entity\DailyReport newEntity(array<string, mixed> $data, array<string, mixed> $options = [])
 * @method \App\Model\Entity\DailyReport get(mixed $primaryKey, array<string, mixed>|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\DailyReport patchEntity(\Cake\Datasource\EntityInterface $entity, array<string, mixed> $data, array<string, mixed> $options = [])
 * @method \App\Model\Entity\DailyReport|false save(\Cake\Datasource\EntityInterface $entity, array<string, mixed> $options = [])
 * @method \App\Model\Entity\DailyReport saveOrFail(\Cake\Datasource\EntityInterface $entity, array<string, mixed> $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class DailyReportsTable extends Table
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

        $this->setTable('daily_reports');
        $this->setDisplayField('report_date');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        // The intern who wrote the report.
        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
            'joinType' => 'INNER',
        ]);
        // The mentor who reviewed it (same users table, different role).
        $this->belongsTo('Reviewers', [
            'foreignKey' => 'reviewed_by',
            'className' => 'Users',
        ]);
        // The discussion under the report, oldest first.
        $this->hasMany('Comments', [
            'foreignKey' => 'daily_report_id',
            'dependent' => true,
            'sort' => ['Comments.created' => 'ASC', 'Comments.id' => 'ASC'],
        ]);
    }

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->date('report_date', ['ymd'], __('Please enter a valid date.'))
            ->requirePresence('report_date', 'create')
            ->notEmptyDate('report_date')
            ->add('report_date', 'notInFuture', [
                'rule' => fn($value): bool => Date::parse($value)->lessThanOrEquals(Date::today()),
                'message' => __('You cannot write a report for a future date.'),
            ]);

        $validator
            ->scalar('report_body')
            ->requirePresence('report_body', 'create')
            ->notEmptyString('report_body', __('Please write what you did today (報告).'))
            ->maxLength('report_body', 5000);

        $validator
            ->decimal('work_hours', null, __('Please enter a number.'))
            ->range('work_hours', [0, 24], __('Work hours must be between 0 and 24.'))
            ->notEmptyString('work_hours');

        $validator
            ->scalar('update_body')
            ->maxLength('update_body', 2000)
            ->allowEmptyString('update_body');

        $validator
            ->scalar('consult_body')
            ->maxLength('consult_body', 2000)
            ->allowEmptyString('consult_body');

        // "Required when there is a consult" is checked in buildRules(),
        // because the form may not send the field at all.
        $validator
            ->inList('consult_priority', DailyReport::PRIORITIES, __('Please choose a valid priority.'))
            ->allowEmptyString('consult_priority');

        $validator
            ->scalar('tomorrow_plan')
            ->maxLength('tomorrow_plan', 2000)
            ->allowEmptyString('tomorrow_plan');

        $validator
            ->integer('condition_score')
            ->range('condition_score', [1, 5], __('Condition must be between 1 and 5.'))
            ->notEmptyString('condition_score');

        return $validator;
    }

    /**
     * Application rules (need the database).
     *
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        // Same rule as the UNIQUE index in the migration, but with a friendly message.
        $rules->add(
            $rules->isUnique(['user_id', 'report_date'], __('You already have a report for this date.')),
            ['errorField' => 'report_date'],
        );
        $rules->add($rules->existsIn(['user_id'], 'Users'), ['errorField' => 'user_id']);
        $rules->add($rules->existsIn(['reviewed_by'], 'Reviewers'), ['errorField' => 'reviewed_by']);
        // A consult (相談) needs a priority so the mentor knows how urgent it is.
        $rules->add(
            fn(DailyReport $report): bool => !$report->hasConsult() || !empty($report->consult_priority),
            'consultPriorityRequired',
            ['errorField' => 'consult_priority', 'message' => __('Please choose a priority for your consult.')],
        );
        $rules->add(
            fn(DailyReport $report): bool => in_array($report->status, DailyReport::STATUSES, true),
            'validStatus',
            ['errorField' => 'status'],
        );

        return $rules;
    }

    /**
     * Search filters for the report list. Every option is optional.
     *
     * Usage: $table->find('search', filters: ['status' => 'submitted', ...])
     *
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\DailyReport> $query Query.
     * @param array<string, mixed> $filters Filters from the query string.
     * @return \Cake\ORM\Query\SelectQuery<\App\Model\Entity\DailyReport>
     */
    public function findSearch(SelectQuery $query, array $filters = []): SelectQuery
    {
        $from = $filters['from'] ?? '';
        if (is_string($from) && $from !== '' && strtotime($from) !== false) {
            $query->where(['DailyReports.report_date >=' => $from]);
        }

        $to = $filters['to'] ?? '';
        if (is_string($to) && $to !== '' && strtotime($to) !== false) {
            $query->where(['DailyReports.report_date <=' => $to]);
        }

        $status = $filters['status'] ?? '';
        if (in_array($status, DailyReport::STATUSES, true)) {
            $query->where(['DailyReports.status' => $status]);
        }

        $userId = $filters['user_id'] ?? '';
        if (is_numeric($userId)) {
            $query->where(['DailyReports.user_id' => (int)$userId]);
        }

        if (!empty($filters['open_consult'])) {
            $query->where([
                'DailyReports.consult_body IS NOT' => null,
                'DailyReports.consult_resolved' => false,
            ]);
        }

        $keyword = trim((string)($filters['q'] ?? ''));
        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $query->where([
                'OR' => [
                    'DailyReports.report_body LIKE' => $like,
                    'DailyReports.update_body LIKE' => $like,
                    'DailyReports.consult_body LIKE' => $like,
                ],
            ]);
        }

        return $query;
    }

    /**
     * Reports that wait for a mentor's review, oldest first.
     *
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\DailyReport> $query Query.
     * @return \Cake\ORM\Query\SelectQuery<\App\Model\Entity\DailyReport>
     */
    public function findWaitingReview(SelectQuery $query): SelectQuery
    {
        return $query
            ->where(['DailyReports.status' => DailyReport::STATUS_SUBMITTED])
            ->orderBy(['DailyReports.submitted_at' => 'ASC', 'DailyReports.id' => 'ASC']);
    }

    /**
     * Unresolved consults (相談) on submitted or reviewed reports,
     * urgent first, then oldest first.
     *
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\DailyReport> $query Query.
     * @return \Cake\ORM\Query\SelectQuery<\App\Model\Entity\DailyReport>
     */
    public function findOpenConsults(SelectQuery $query): SelectQuery
    {
        $urgentFirst = $query->expr()->case()
            ->when(['DailyReports.consult_priority' => DailyReport::PRIORITY_URGENT])->then(0)
            ->when(['DailyReports.consult_priority' => DailyReport::PRIORITY_NORMAL])->then(1)
            ->else(2);

        return $query
            ->where([
                'DailyReports.consult_body IS NOT' => null,
                'DailyReports.consult_resolved' => false,
                'DailyReports.status !=' => DailyReport::STATUS_DRAFT,
            ])
            ->orderBy([$urgentFirst, 'DailyReports.report_date' => 'ASC']);
    }

    /**
     * Reports written by the interns of one mentor.
     *
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\DailyReport> $query Query.
     * @param int $mentorId Mentor's user id.
     * @return \Cake\ORM\Query\SelectQuery<\App\Model\Entity\DailyReport>
     */
    public function findForMentor(SelectQuery $query, int $mentorId): SelectQuery
    {
        return $query
            ->innerJoinWith('Users', fn(SelectQuery $q) => $q->where(['Users.mentor_id' => $mentorId]));
    }

    /**
     * Reports for a date range (inclusive).
     *
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\DailyReport> $query Query.
     * @param \Cake\I18n\Date $from First day.
     * @param \Cake\I18n\Date $to Last day.
     * @return \Cake\ORM\Query\SelectQuery<\App\Model\Entity\DailyReport>
     */
    public function findBetween(SelectQuery $query, Date $from, Date $to): SelectQuery
    {
        return $query->where([
            'DailyReports.report_date >=' => $from,
            'DailyReports.report_date <=' => $to,
        ]);
    }
}
