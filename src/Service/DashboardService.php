<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\DailyReport;
use App\Model\Entity\User;
use App\Model\Table\DailyReportsTable;
use App\Model\Table\UsersTable;
use Cake\I18n\Date;

/**
 * Collects the numbers and lists shown on the home dashboard.
 *
 * Each role gets its own method, and every query is limited to what that
 * role may see (the same rules as the policies):
 * - intern: own reports
 * - mentor: their interns' non-draft reports
 * - admin:  everything except drafts
 */
class DashboardService
{
    /**
     * Condition score at or below this value is shown as a warning to mentors.
     */
    public const LOW_CONDITION = 2;

    private Date $today;

    /**
     * @param \App\Model\Table\DailyReportsTable $reports DailyReports table.
     * @param \App\Model\Table\UsersTable $users Users table.
     * @param \Cake\I18n\Date|null $today "Today" (injectable so tests are stable).
     */
    public function __construct(
        private DailyReportsTable $reports,
        private UsersTable $users,
        ?Date $today = null,
    ) {
        $this->today = $today ?? Date::today();
    }

    /**
     * @param \App\Model\Entity\User $intern Logged-in intern.
     * @return array<string, mixed>
     */
    public function forIntern(User $intern): array
    {
        $own = fn() => $this->reports->find()->where(['DailyReports.user_id' => $intern->id]);
        $weekStart = $this->today->startOfWeek();

        $todayReport = $own()->where(['DailyReports.report_date' => $this->today])->first();
        $weekCount = $own()
            ->find('between', from: $weekStart, to: $this->today)
            ->where(['DailyReports.status !=' => DailyReport::STATUS_DRAFT])
            ->count();
        $avgCondition = $own()
            ->find('between', from: $this->today->subDays(6), to: $this->today)
            ->select(['avg' => $own()->func()->avg('DailyReports.condition_score')])
            ->disableHydration()
            ->first();

        return [
            'todayReport' => $todayReport,
            'weekCount' => $weekCount,
            // Mon..today, so the intern sees "3 of 4 days" on a Thursday.
            'weekDays' => $weekStart->diffInDays($this->today) + 1,
            'needsRevision' => $own()
                ->where(['DailyReports.status' => DailyReport::STATUS_NEEDS_REVISION])
                ->orderBy(['DailyReports.report_date' => 'DESC'])
                ->all(),
            'openConsultCount' => $own()->find('openConsults')->count(),
            'avgCondition' => $avgCondition['avg'] ?? null,
            'recent' => $own()
                ->orderBy(['DailyReports.report_date' => 'DESC'])
                ->limit(5)
                ->all(),
        ];
    }

    /**
     * @param \App\Model\Entity\User $mentor Logged-in mentor.
     * @return array<string, mixed>
     */
    public function forMentor(User $mentor): array
    {
        $mine = fn() => $this->reports->find('forMentor', mentorId: $mentor->id)->contain(['Users']);

        $interns = $this->users->find('active')
            ->where(['Users.mentor_id' => $mentor->id, 'Users.role' => User::ROLE_INTERN])
            ->orderBy(['Users.name' => 'ASC'])
            ->all();

        // Today's report of each intern, keyed by user id. Drafts count as
        // "not submitted yet" because the mentor cannot read them.
        $todayByIntern = $mine()
            ->where([
                'DailyReports.report_date' => $this->today,
                'DailyReports.status !=' => DailyReport::STATUS_DRAFT,
            ])
            ->all()
            ->indexBy('user_id')
            ->toArray();

        return [
            'interns' => $interns,
            'todayByIntern' => $todayByIntern,
            'waitingCount' => $mine()->find('waitingReview')->count(),
            'waiting' => $mine()->find('waitingReview')->limit(10)->all(),
            'openConsultCount' => $mine()->find('openConsults')->count(),
            'openConsults' => $mine()->find('openConsults')->limit(5)->all(),
            'lowCondition' => $mine()
                ->find('between', from: $this->today->subDays(2), to: $this->today)
                ->where([
                    'DailyReports.condition_score <=' => self::LOW_CONDITION,
                    'DailyReports.status !=' => DailyReport::STATUS_DRAFT,
                ])
                ->orderBy(['DailyReports.report_date' => 'DESC'])
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forAdmin(): array
    {
        $visible = fn() => $this->reports->find()
            ->where(['DailyReports.status !=' => DailyReport::STATUS_DRAFT]);

        $roleCounts = $this->users->find('active')
            ->select(['role', 'total' => $this->users->find()->func()->count('*')])
            ->groupBy(['role'])
            ->disableHydration()
            ->all()
            ->combine('role', 'total')
            ->toArray();

        // Per mentor: how many interns and how many reports wait for them.
        $mentors = $this->users->find('mentors')->all();
        $mentorRows = [];
        /** @var \App\Model\Entity\User $mentor */
        foreach ($mentors as $mentor) {
            $mentorRows[] = [
                'mentor' => $mentor,
                'interns' => $this->users->find()->where(['Users.mentor_id' => $mentor->id])->count(),
                'waiting' => $this->reports->find('forMentor', mentorId: $mentor->id)
                    ->find('waitingReview')
                    ->count(),
            ];
        }

        return [
            'roleCounts' => $roleCounts,
            'submittedToday' => $visible()->where(['DailyReports.report_date' => $this->today])->count(),
            'activeInterns' => (int)($roleCounts[User::ROLE_INTERN] ?? 0),
            'waitingCount' => $this->reports->find('waitingReview')->count(),
            'openConsultCount' => $this->reports->find('openConsults')->count(),
            'mentorRows' => $mentorRows,
        ];
    }
}
