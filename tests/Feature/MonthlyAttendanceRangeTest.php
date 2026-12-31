<?php

namespace Tests\Feature;

use App\Models\AttendanceCycle;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MonthlyAttendanceRangeTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['attendance-reports.index', 'satpam_id', 'satpam'])]
    #[TestWith(['cleaning-attendance-reports.index', 'cleaning_id', 'kebersihan'])]
    public function test_report_includes_only_selected_month_when_opened_on_day_31(string $route, string $userKey, string $role): void
    {
        $this->travelTo('2026-12-31 10:00:00');
        $user = $this->createUserWithRole($role);
        $this->createBoundaryCycles($user);

        $report = $this->actingAs($this->createUserWithRole('admin'))
            ->get(route($route, [$userKey => $user->id, 'month' => '2026-11']))
            ->assertOk()
            ->viewData('report');

        $this->assertSame('2026-11', $report['month']->format('Y-m'));
        $this->assertSame('2 siklus', $report['summaryCards'][3]['value']);
        $this->assertSame('missed', $report['dailyPointRows']->last()['points']->first()['status_category']);
    }

    #[TestWith(['attendance-logs.index', 'satpam'])]
    #[TestWith(['cleaning-attendance-logs.index', 'kebersihan'])]
    public function test_log_table_includes_last_day_of_selected_month_when_opened_on_day_31(string $route, string $role): void
    {
        $this->travelTo('2026-12-31 10:00:00');
        $user = $this->createUserWithRole($role);
        $this->createBoundaryCycles($user);

        $rows = $this->actingAs($this->createUserWithRole('admin'))
            ->get(route($route, ['user_id' => $user->id, 'month' => '2026-11']))
            ->assertOk()
            ->viewData('dailyRows');

        $this->assertSame(
            ['2026-11-01', '2026-11-30'],
            $rows->filter(fn (array $row): bool => $row['cycle'] !== null)
                ->map(fn (array $row): string => $row['date']->toDateString())
                ->values()
                ->all(),
        );
    }

    /**
     * Siklus pada batas November beserta tetangganya di bulan lain.
     */
    private function createBoundaryCycles(User $user): void
    {
        foreach (['2026-10-31', '2026-11-01', '2026-11-30', '2026-12-01'] as $date) {
            AttendanceCycle::query()->create([
                'user_id' => $user->id,
                'cycle_date' => $date,
                'started_at' => $date.' 08:00:00',
                'expected_end_at' => $date.' 17:00:00',
                'status' => AttendanceCycle::STATUS_CLOSED,
            ]);
        }
    }

    private function createUserWithRole(string $name): User
    {
        $role = Role::query()->firstOrCreate(['name' => $name], ['display_name' => ucfirst($name)]);
        $user = User::factory()->create();
        $user->addRole($role);

        return $user;
    }
}
