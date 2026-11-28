<?php

namespace Tests\Feature;

use App\Models\{AcademicRecord, Module, MqaClassification, Role, User};
use App\Services\PloSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Http};
use Tests\TestCase;

class PloSourceIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.plo.source'=>'database', 'database.connections.plo_source'=>[
            'driver'=>'sqlite', 'database'=>':memory:', 'prefix'=>'', 'username'=>'select_only',
        ]]);
        DB::purge('plo_source');
        foreach (explode(';', file_get_contents(base_path('tests/Fixtures/lecturer-plo-schema.sql'))) as $statement) {
            if (trim($statement)) DB::connection('plo_source')->unprepared($statement);
        }
        Role::firstOrCreate(['id'=>4], ['name'=>'Student']);
        MqaClassification::create(['id'=>1,'name'=>'Core','min_credits'=>3]);
        Module::create(['module_code'=>'PLO101','module_name'=>'Mapped curriculum module','credit_hours'=>3,'classification_id'=>1]);
        User::factory()->create(['student_id'=>'ACTUAL001','role_id'=>4]);
    }

    private function completedSource(): void
    {
        $db=DB::connection('plo_source');
        $db->table('students')->insert(['id'=>11,'student_id'=>'ACTUAL001']);
        $db->table('semesters')->insert(['id'=>4,'name'=>'Sep 2026']);
        $db->table('modules')->insert(['id'=>21,'module_code'=>'PLO101','semester_id'=>4]);
        $db->table('assessments')->insert([
            ['id'=>31,'module_id'=>21,'weightage'=>60,'is_final'=>0],
            ['id'=>32,'module_id'=>21,'weightage'=>40,'is_final'=>1],
        ]);
        $db->table('results')->insert([
            ['id'=>41,'std_id'=>11,'assessment_id'=>31,'o_marks'=>90,'w_marks'=>54],
            ['id'=>42,'std_id'=>11,'assessment_id'=>32,'o_marks'=>80,'w_marks'=>32],
        ]);
    }

    public function test_actual_lecturer_schema_can_be_empty_without_generating_results(): void
    {
        $stats=app(PloSyncService::class)->sync();
        $this->assertEquals('success',$stats['status']);
        $this->assertEquals(0,$stats['imported_records']);
        $this->assertDatabaseCount('academic_records',0);
        Http::assertNothingSent();
    }

    public function test_direct_reader_imports_matching_results_with_provenance_and_no_source_writes(): void
    {
        $this->completedSource();
        $before=DB::connection('plo_source')->table('results')->orderBy('id')->get()->toJson();
        $stats=app(PloSyncService::class)->sync();
        $this->assertEquals('success',$stats['status']);
        $record=AcademicRecord::firstOrFail();
        $this->assertEquals('A',$record->grade);
        $this->assertEquals(4,$record->grade_points);
        $this->assertEquals('plo_database',$record->source_system);
        $this->assertNotEmpty($record->source_payload_hash);
        $this->assertNotNull($record->source_synced_at);
        $this->assertEquals($before,DB::connection('plo_source')->table('results')->orderBy('id')->get()->toJson());
        app(PloSyncService::class)->sync();
        $this->assertEquals(1,AcademicRecord::count());
        Http::assertNothingSent();
    }

    public function test_missing_assessment_marks_do_not_become_fake_fail_grades(): void
    {
        $this->completedSource();
        DB::connection('plo_source')->table('results')->where('id',42)->delete();
        $stats=app(PloSyncService::class)->sync();
        $this->assertEquals('partial',$stats['status']);
        $this->assertEquals(0,AcademicRecord::count());
        $this->assertNotEmpty($stats['warnings']);
    }

    public function test_invalid_weighted_marks_do_not_overwrite_verified_results(): void
    {
        $this->completedSource();
        app(PloSyncService::class)->sync();
        $before=AcademicRecord::firstOrFail()->getAttributes();
        DB::connection('plo_source')->table('results')->where('id',42)->update(['w_marks'=>99]);
        $stats=app(PloSyncService::class)->sync();
        $this->assertEquals('unavailable',$stats['status']);
        $this->assertEquals($before,AcademicRecord::firstOrFail()->getAttributes());
    }

    public function test_legacy_and_unknown_results_are_excluded_until_reverified(): void
    {
        AcademicRecord::create(['student_id'=>User::where('role_id',4)->first()->id,'module_id'=>Module::first()->id,'grade'=>'A+','grade_points'=>4,'completion_semester'=>'May 2025','source_system'=>'legacy_unverified']);
        $this->assertEquals(0,AcademicRecord::count());
        $this->assertEquals(1,AcademicRecord::withoutGlobalScope('verified_source')->count());
    }

    public function test_api_outage_has_no_sqlite_or_other_automatic_fallback(): void
    {
        $this->completedSource(); // Even available data in another source must not be used.
        config(['services.plo.source'=>'api','services.plo.url'=>'https://plo.example.test/api/export']);
        Http::fake(['*'=>Http::response([],503)]);
        $stats=app(PloSyncService::class)->sync();
        $this->assertEquals('unavailable',$stats['status']);
        $this->assertEquals(0,AcademicRecord::count());
        $this->assertDatabaseHas('plo_sync_runs',['status'=>'unavailable']);
    }

    public function test_malformed_api_payload_is_rejected_without_partial_imports(): void
    {
        config(['services.plo.source'=>'api','services.plo.url'=>'https://plo.example.test/api/export']);
        Http::fake(['*'=>Http::response([['student_id'=>'ACTUAL001','results'=>[['module_code'=>'PLO101']]]])]);
        $stats=app(PloSyncService::class)->sync();
        $this->assertEquals('unavailable',$stats['status']);
        $this->assertEquals(0,AcademicRecord::count());
    }

    public function test_normal_seeding_has_no_students_grades_or_fake_curriculum(): void
    {
        $before=User::count();
        $this->seed();
        $this->assertEquals($before,User::count());
        $this->assertEquals(0,AcademicRecord::count());
        $this->assertEquals(0,\App\Models\StudyPlan::count());
        $this->assertEquals(0,\App\Models\Program::count());
    }

    public function test_confirmed_demo_accounts_are_hidden_even_from_normal_trash_views(): void
    {
        $user=User::where('student_id','ACTUAL001')->firstOrFail();
        DB::table('users')->where('id',$user->id)->update(['data_origin'=>'confirmed_demo','deleted_at'=>now()]);
        $this->assertNull(User::withTrashed()->find($user->id));
        $this->assertDatabaseHas('users',['id'=>$user->id,'data_origin'=>'confirmed_demo']);
    }

    public function test_explicit_api_source_imports_traceable_results_and_keeps_exemptions_separate(): void
    {
        $student=User::where('student_id','ACTUAL001')->firstOrFail();
        AcademicRecord::create(['student_id'=>$student->id,'module_id'=>Module::first()->id,'grade'=>'EX','grade_points'=>0,'completion_semester'=>'Credit Transfer','source_system'=>'credit_transfer']);
        config(['services.plo.source'=>'api','services.plo.url'=>'https://plo.example.test/api/export']);
        Http::fake(['*'=>Http::response([['student_id'=>'ACTUAL001','results'=>[[
            'module_code'=>'PLO101','completion_semester'=>'Sep 2026','coursework_weightage'=>60,
            'coursework_weighted'=>54,'final_raw'=>80,'final_weighted'=>32,'has_final_exam'=>true,
        ]]]])]);
        $stats=app(PloSyncService::class)->sync();
        $this->assertEquals('success',$stats['status']);
        $this->assertDatabaseHas('academic_records',['source_system'=>'plo_api','grade'=>'A']);
        $this->assertDatabaseHas('academic_records',['source_system'=>'credit_transfer','grade'=>'EX']);
        $this->assertEquals(1,AcademicRecord::count());
        $this->assertEquals(2,AcademicRecord::withoutGlobalScope('verified_source')->count());
    }
}
