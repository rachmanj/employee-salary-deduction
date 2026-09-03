<?php

namespace Tests\Feature;

use App\Imports\PayrollReportKlasifikasiImport;
use App\Models\PayrollReport;
use App\Models\PayrollReportPayment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PayrollReportPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo(['payroll.manage', 'payroll.view']);
    }

    public function test_klasifikasi_import_parses_payment_details_section(): void
    {
        $import = new PayrollReportKlasifikasiImport;
        $import->array($this->paymentFixtureRows());

        $this->assertCount(17, $import->parsedPayments);

        $bankRows = $import->parsedPayments->where('group', 'bank')->values();
        $this->assertCount(5, $bankRows);

        $labelledBank = $bankRows->where('is_total', false)->values();
        $this->assertCount(4, $labelledBank);
        $this->assertSame('Mandiri', $labelledBank[0]['label']);
        $this->assertSame(1168139608.0, $labelledBank[0]['amount']);
        $this->assertNull($labelledBank[0]['account_number']);
        $this->assertSame('BPD', $labelledBank[1]['label']);
        $this->assertSame(852960561.0, $labelledBank[1]['amount']);
        $this->assertSame('BNI', $labelledBank[2]['label']);
        $this->assertSame(440991297.0, $labelledBank[2]['amount']);
        $this->assertSame('BCA', $labelledBank[3]['label']);
        $this->assertSame(6029333390.0, $labelledBank[3]['amount']);

        $bankTotal = $bankRows->firstWhere('is_total', true);
        $this->assertNotNull($bankTotal);
        $this->assertNull($bankTotal['label']);
        $this->assertNull($bankTotal['account_number']);
        $this->assertSame(8491424856.0, $bankTotal['amount']);

        $cashRows = $import->parsedPayments->where('group', 'cash')->values();
        $this->assertCount(12, $cashRows);

        $labelledCash = $cashRows->where('is_total', false)->values();
        $this->assertCount(11, $labelledCash);
        $this->assertSame('Cash 017C', $labelledCash[0]['label']);
        $this->assertSame(2250000.0, $labelledCash[0]['amount']);
        $this->assertSame('Cash 022C', $labelledCash[2]['label']);
        $this->assertSame(0.0, $labelledCash[2]['amount']);
        $this->assertSame('Cash 025C', $labelledCash[3]['label']);
        $this->assertSame(0.0, $labelledCash[3]['amount']);
        $this->assertSame('Cash HO (Pph 21)', $labelledCash[9]['label']);
        $this->assertSame(319230821.0, $labelledCash[9]['amount']);
        $this->assertSame('ARKA Life', $labelledCash[10]['label']);
        $this->assertSame(10000000.0, $labelledCash[10]['amount']);

        $cashSubtotal = $cashRows->firstWhere('is_total', true);
        $this->assertNotNull($cashSubtotal);
        $this->assertNull($cashSubtotal['label']);
        $this->assertSame(1144460202.0, $cashSubtotal['amount']);

        $this->assertSame([
            'payment_total' => 9635885058.0,
            'salary_total' => 9635885057.0,
            'payment_difference' => 1.0,
        ], $import->parsedSummary);
    }

    public function test_klasifikasi_import_without_payment_section_returns_empty_details(): void
    {
        $rows = [
            ['Klasifikasi', 'ProjectA', '', 'Total', ''],
            ['', 'Jumlah Karyawan', 'Nilai', 'Jumlah Karyawan', 'Nilai'],
            ['Gaji', 5, 1000, 5, 1000],
        ];

        $import = new PayrollReportKlasifikasiImport;
        $import->array($rows);

        $this->assertTrue($import->parsedPayments->isEmpty());
        $this->assertNull($import->parsedSummary);
    }

    public function test_store_persists_payment_details_and_show_page_loads(): void
    {
        $file = $this->createPaymentFixtureSpreadsheet();

        $response = $this->actingAs($this->user)->post(route('payroll-reports.store'), [
            'file' => $file,
            'period_month' => 7,
            'period_year' => 2026,
        ]);

        $response->assertRedirect(route('payroll-reports.index'));
        $response->assertSessionHas('success');

        $report = PayrollReport::first();
        $this->assertNotNull($report);
        $this->assertSame('klasifikasi_by_project', $report->report_format);
        $this->assertSame('9635885058.00', $report->payment_total);
        $this->assertSame('9635885057.00', $report->salary_total);
        $this->assertSame('1.00', $report->payment_difference);

        $this->assertDatabaseCount('payroll_report_payments', 17);
        $this->assertSame(17, PayrollReportPayment::where('payroll_report_id', $report->id)->count());

        $showResponse = $this->actingAs($this->user)->get(route('payroll-reports.show', $report));
        $showResponse->assertOk();
    }

    private function paymentFixtureRows(): array
    {
        return [
            ['Klasifikasi', 'ProjectA', '', 'Total', ''],
            ['', 'Jumlah Karyawan', 'Nilai', 'Jumlah Karyawan', 'Nilai'],
            ['Gaji', 1, 9635885057, 0, 0],
            ['', '', '', 'RINCIAN PEMBAYARAN', '', '', '', ''],
            ['', '', '', '', '', 'VIA BANK GAJI :', '', ''],
            ['', '', '', 'PROGRAM GAJI', '', 'Mandiri', '', '1168139608'],
            ['', '', '', '', '', 'BPD', '', '852960561'],
            ['', '', '', '', '', 'BNI', '', '440991297'],
            ['', '', '', '', '', 'BCA', '', '6029333390'],
            ['', '', '', '', '', '', '', '=SUM(G25:G28)'],
            ['', '', '', '', '', 'VIA CASH :', '', ''],
            ['', '', '', '', '', 'Cash 017C', '', '2250000'],
            ['', '', '', '', '', 'Cash 021C', '', '750000'],
            ['', '', '', '', '', 'Cash 022C', '', '0'],
            ['', '', '', '', '', 'Cash 025C', '', '0'],
            ['', '', '', '', '', 'Cash HO Site', '', '285333897'],
            ['', '', '', '', '', 'Cash HO', '', '381778599'],
            ['', '', '', '', '', 'Cash Daily', '', '29269391'],
            ['', '', '', '', '', 'Cash APS', '', '88037188'],
            ['', '', '', '', '', 'Cash HO Kompensasi', '', '27810306'],
            ['', '', '', '', '', 'Cash HO (Pph 21)', '', '319230821'],
            ['', '', '', '', '', 'ARKA Life', '', '10000000'],
            ['', '', '', '', '', '', '', '=SUM(G32:G42)'],
            ['', '', '', '', '', 'Total Pembayaran', '', '=+G29+G43'],
            ['', '', '', '', '', 'Total Salary', '', '=Q16'],
            ['', '', '', '', '', 'Selisih', '', '=G46-G47'],
        ];
    }

    private function createPaymentFixtureSpreadsheet(): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($this->paymentFixtureRows() as $rowIndex => $row) {
            foreach ($row as $colIndex => $value) {
                $sheet->setCellValueByColumnAndRow($colIndex + 1, $rowIndex + 1, $value);
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'payroll-payment-test-').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile(
            $path,
            'report-july-2026.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }
}
