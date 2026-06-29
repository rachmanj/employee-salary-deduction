<?php

namespace Tests\Feature;

use App\Models\Deduction;
use App\Models\DeductionCategory;
use App\Models\DeductionImport;
use App\Models\DeductionReport;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DeductionImportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private DeductionCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo('deductions.manage');

        $this->category = DeductionCategory::create([
            'name' => 'Loan',
            'type' => DeductionCategory::TYPE_ON_SLIP,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_import_creates_batch_and_deductions_skipping_invalid_rows(): void
    {
        $employee = $this->createEmployee('12345');
        $csv = "nik,amount\n{$employee->nik},150000\nUNKNOWN,50000\n{$employee->nik},bad\n";
        $file = UploadedFile::fake()->createWithContent('deductions.csv', $csv);

        $response = $this->actingAs($this->user)->post(route('deductions.import.store'), [
            'file' => $file,
            'deduction_category_id' => $this->category->id,
            'period_month' => 6,
            'period_year' => 2026,
        ]);

        $response->assertRedirect(route('deductions.imports.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseCount('deduction_imports', 1);
        $this->assertDatabaseCount('deductions', 1);

        $import = DeductionImport::first();
        $this->assertSame(1, $import->row_count);
        $this->assertSame(2, $import->skipped_count);
        $this->assertSame('deductions.csv', $import->original_filename);

        $deduction = Deduction::first();
        $this->assertSame($employee->id, $deduction->employee_id);
        $this->assertSame($import->id, $deduction->deduction_import_id);
        $this->assertSame('150000.00', $deduction->amount);
        $this->assertSame(1, $deduction->total_installments);
        $this->assertSame(0, $deduction->paid_installments);
    }

    public function test_undo_deletes_batch_deductions(): void
    {
        $employee = $this->createEmployee('67890');
        $csv = "{$employee->nik},200000\n";
        $file = UploadedFile::fake()->createWithContent('deductions.csv', $csv);

        $this->actingAs($this->user)->post(route('deductions.import.store'), [
            'file' => $file,
            'deduction_category_id' => $this->category->id,
            'period_month' => 7,
            'period_year' => 2026,
        ]);

        $import = DeductionImport::first();
        $this->assertDatabaseCount('deductions', 1);

        $response = $this->actingAs($this->user)
            ->delete(route('deductions.imports.undo', $import));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseCount('deductions', 0);
        $this->assertDatabaseCount('deduction_imports', 0);
    }

    public function test_undo_is_blocked_when_period_report_is_locked(): void
    {
        $employee = $this->createEmployee('11111');
        $csv = "{$employee->nik},100000\n";
        $file = UploadedFile::fake()->createWithContent('deductions.csv', $csv);

        $this->actingAs($this->user)->post(route('deductions.import.store'), [
            'file' => $file,
            'deduction_category_id' => $this->category->id,
            'period_month' => 8,
            'period_year' => 2026,
        ]);

        DeductionReport::create([
            'period_month' => 8,
            'period_year' => 2026,
            'status' => DeductionReport::STATUS_LOCKED,
            'file_path' => 'deduction-reports/2026-08.xlsx',
            'generated_by' => $this->user->id,
        ]);

        $import = DeductionImport::first();

        $response = $this->actingAs($this->user)
            ->delete(route('deductions.imports.undo', $import));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('deductions', 1);
        $this->assertDatabaseCount('deduction_imports', 1);
    }

    private function createEmployee(string $nik): Employee
    {
        return Employee::create([
            'nik' => $nik,
            'fullname' => 'Test Employee '.$nik,
            'project_code' => '000H',
            'is_active' => true,
        ]);
    }
}
