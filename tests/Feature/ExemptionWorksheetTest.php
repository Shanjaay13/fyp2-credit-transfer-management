<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use App\Services\ExemptionWorksheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExemptionWorksheetTest extends TestCase
{
    use RefreshDatabase;

    private function prepare(): Application
    {
        Storage::fake('local');
        foreach (['portal:demo-accounts', 'portal:seed-testing', 'portal:seed-planning-demo', 'portal:seed-governance-demo'] as $c) {
            $this->artisan($c)->assertSuccessful();
        }$this->actingAs(User::where('email', 'demo.admin@example.test')->firstOrFail());

        return Application::where('reference', 'DEMO-PLANNING-001')->firstOrFail();
    }

    public function test_form_preview_and_excel_preserve_template_structure_and_tailor_current_data(): void
    {
        $a = $this->prepare();
        $grid = app(ExemptionWorksheet::class)->data($a, $a->reviewedAssessment());
        $this->assertSame(2, $grid['spans']['A10']['cols']);
        $this->assertTrue($grid['covered']['B10']);

        $this->get('/exemptions/'.$a->id)->assertOk()->assertSee('data-worksheet-window',false)->assertSee('Open full-screen worksheet')->assertSee($a->name)
            ->assertSee('Preview Official transcript in a new tab')->assertSee('Download Official transcript');
        $this->get('/exemptions/'.$a->id.'?embedded=1')->assertOk()->assertSee('Download CSV')->assertSee('exemption-sheet')
            ->assertSee('100%')->assertSee('Fit to window')->assertSee('Actual size');
        $response = $this->get('/exemptions/'.$a->id.'/export/xlsx')->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'sheet-test');
        file_put_contents($path, $response->getContent());
        $z = new \ZipArchive;
        $this->assertTrue($z->open($path));
        $template = new \ZipArchive;
        $template->open(base_path('docs/templates/exemption-layout.xlsx'));
        $this->assertSame($template->getFromName('xl/styles.xml'), $z->getFromName('xl/styles.xml'));
        $sheet = $z->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString($a->name, $sheet);
        $this->assertStringContainsString('DEMO101', $sheet);
        $this->assertStringNotContainsString('Information Technology Essentials', $sheet);
        $this->assertSame(substr_count($template->getFromName('xl/worksheets/sheet1.xml'), 'mergeCell '), substr_count($sheet, 'mergeCell '));
        $this->assertFalse($z->getFromName('xl/worksheets/sheet2.xml'));
        $z->close();
        $template->close();
        unlink($path);
    }

    public function test_exports_are_scoped_and_csv_escapes_spreadsheet_formulas(): void
    {
        $a = $this->prepare();
        $a->update(['name' => '=1+2']);
        $csv = $this->get('/exemptions/'.$a->id.'/export/csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=1+2", $csv);
        $other = Application::where('reference', 'DEMO-CT-001')->firstOrFail();
        $version = $a->assessments()->firstOrFail()->id;
        $this->get('/exemptions/'.$other->id.'/export/xlsx?version='.$version)->assertNotFound();
        $this->actingAs(User::where('email', 'demo.lecturer@example.test')->firstOrFail())->get('/exemptions/'.$a->id.'/export/xlsx')->assertForbidden();
    }

    public function test_admin_edit_handler_captures_identity_and_inspector_renders_table_columns(): void
    {
        $a = $this->prepare();
        $this->get('/admin/dashboard?view=students')->assertOk()->assertSee('const studentId=currentDrawerStudentId; closeStudentDrawer(); openEditStudentModal(studentId)', false);
        $this->get('/admin/database-viewer?table=users')->assertOk()->assertSee('database-grid')->assertSee('<th scope="col">email</th>', false)->assertDontSee('<th scope="col">password</th>', false);
    }
}
