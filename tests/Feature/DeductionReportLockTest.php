<?php

namespace Tests\Feature;

use App\Models\Deduction;
use App\Models\DeductionCategory;
use App\Models\DeductionInstallmentLog;
use App\Models\DeductionReport;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeductionReportLockTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo('deductions.manage');
    }

    public function test_lock_increments_paid_installments_and_writes_audit_log(): void
    {
        $periodMonth = 6;
        $periodYear = 2026;

        $deduction = $this->createDeduction($periodMonth, $periodYear, paid: 0, total: 2);
        $report = $this->createReport($periodMonth, $periodYear);

        $response = $this->actingAs($this->user)
            ->post(route('deduction-reports.lock', $report));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $deduction->refresh();
        $report->refresh();

        $this->assertSame(1, $deduction->paid_installments);
        $this->assertSame(DeductionReport::STATUS_LOCKED, $report->status);
        $this->assertDatabaseHas('deduction_installment_logs', [
            'deduction_id' => $deduction->id,
            'period_month' => $periodMonth,
            'period_year' => $periodYear,
            'paid_before' => 0,
            'paid_after' => 1,
            'locked_by' => $this->user->id,
        ]);
    }

    public function test_unlock_reverses_paid_installments_and_resets_report_to_draft(): void
    {
        $periodMonth = 6;
        $periodYear = 2026;

        $deduction = $this->createDeduction($periodMonth, $periodYear, paid: 0, total: 2);
        $report = $this->createReport($periodMonth, $periodYear);

        $this->actingAs($this->user)->post(route('deduction-reports.lock', $report));
        $deduction->refresh();

        $this->assertSame(1, $deduction->paid_installments);

        $response = $this->actingAs($this->user)
            ->post(route('deduction-reports.unlock', $report));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $deduction->refresh();
        $report->refresh();

        $this->assertSame(0, $deduction->paid_installments);
        $this->assertSame(DeductionReport::STATUS_DRAFT, $report->status);
        $this->assertNull($report->locked_by);
        $this->assertNull($report->locked_at);
        $this->assertDatabaseCount('deduction_installment_logs', 0);
    }

    public function test_destroy_file_removes_excel_but_keeps_report_record(): void
    {
        Storage::fake();

        $report = $this->createReport(6, 2026);
        Storage::put($report->file_path, 'fake excel content');

        $response = $this->actingAs($this->user)
            ->delete(route('deduction-reports.destroy-file', $report));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $report->refresh();

        $this->assertNull($report->file_path);
        $this->assertDatabaseHas('deduction_reports', ['id' => $report->id]);
        Storage::assertMissing('deduction-reports/2026-06.xlsx');
    }

    public function test_destroy_file_is_blocked_for_locked_reports(): void
    {
        Storage::fake();

        $report = $this->createReport(6, 2026, DeductionReport::STATUS_LOCKED);
        Storage::put($report->file_path, 'fake excel content');

        $response = $this->actingAs($this->user)
            ->delete(route('deduction-reports.destroy-file', $report));

        $response->assertForbidden();
        Storage::assertExists($report->file_path);
    }

    public function test_lock_skips_fully_paid_deductions(): void
    {
        $periodMonth = 6;
        $periodYear = 2026;

        $deduction = $this->createDeduction($periodMonth, $periodYear, paid: 2, total: 2);
        $report = $this->createReport($periodMonth, $periodYear);

        $this->actingAs($this->user)->post(route('deduction-reports.lock', $report));

        $deduction->refresh();

        $this->assertSame(2, $deduction->paid_installments);
        $this->assertSame(0, DeductionInstallmentLog::count());
    }

    private function createDeduction(int $month, int $year, int $paid, int $total): Deduction
    {
        $employee = Employee::create([
            'nik' => 'EMP'.fake()->unique()->numerify('####'),
            'fullname' => 'Test Employee',
            'project_code' => '000H',
            'is_active' => true,
        ]);

        $category = DeductionCategory::create([
            'name' => 'Loan',
            'type' => DeductionCategory::TYPE_ON_SLIP,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        return Deduction::create([
            'employee_id' => $employee->id,
            'deduction_category_id' => $category->id,
            'amount' => 100000,
            'total_installments' => $total,
            'paid_installments' => $paid,
            'period_month' => $month,
            'period_year' => $year,
            'created_by' => $this->user->id,
        ]);
    }

    private function createReport(int $month, int $year, string $status = DeductionReport::STATUS_DRAFT): DeductionReport
    {
        return DeductionReport::create([
            'period_month' => $month,
            'period_year' => $year,
            'status' => $status,
            'file_path' => sprintf('deduction-reports/%d-%02d.xlsx', $year, $month),
            'generated_by' => $this->user->id,
        ]);
    }
}
