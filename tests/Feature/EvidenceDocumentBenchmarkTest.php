<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\MqaClassification;
use App\Models\Program;
use App\Models\StudyPlan;
use App\Models\User;
use App\Services\ModuleMappingSuggestions;
use App\Services\SyllabusEvidenceReader;
use App\Services\TranscriptReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EvidenceDocumentBenchmarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_transcripts_match_the_reference_rows_across_five_layouts(): void
    {
        $reader = app(TranscriptReader::class);

        foreach ($this->reference()['transcripts'] as $file => $expected) {
            $result = $reader->read($this->fixture($file), pathinfo($file, PATHINFO_EXTENSION));
            $actual = array_map(fn ($row) => [
                $row['source_code'], $row['source_title'], $row['source_credits'], $row['source_grade'],
            ], $result['rows']);
            $expected = array_map(fn ($row) => [$row[0], $row[1], $row[2] === null ? null : (float) $row[2], $row[3]], $expected);

            $this->assertSame($expected, $actual, $file);
            $this->assertSame(0, $result['skipped'], $file);
            $this->assertSame($file === 'northmere-retakes.csv' ? [true, true, false] : [false, false, false],
                array_column($result['rows'], 'repeated'), $file);
            $this->assertSame($file === 'northmere-retakes.csv' ? [[], [], ['Credits']] : [[], [], []],
                array_column($result['rows'], 'missing'), $file);
            if ($file === 'larkstone-transcript.xlsx') {
                $this->assertSame('letter grades', $result['scale']);
            }
        }
    }

    public function test_a_scanned_table_requires_manual_transcript_entry(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('No readable module table');
        app(TranscriptReader::class)->read($this->fixture($this->reference()['reject_transcript']), 'pdf');
    }

    public function test_labelled_syllabus_excerpts_match_reference_text(): void
    {
        $reader = app(SyllabusEvidenceReader::class);

        foreach ($this->reference()['syllabi'] as $file => $expected) {
            $result = $reader->read($this->fixture($file), pathinfo($file, PATHINFO_EXTENSION));

            $this->assertSame($expected, [$result['module_code'], $result['source_outline'], $result['source_outcomes']], $file);
            $this->assertFalse($result['truncated'], $file);
        }
    }

    public function test_an_unlabelled_syllabus_requires_manual_excerpts(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('No labelled outline');
        app(SyllabusEvidenceReader::class)->read($this->fixture($this->reference()['reject_syllabus']), 'docx');
    }

    public function test_a_renamed_source_and_a_two_module_group_can_surface_the_same_target(): void
    {
        Program::create(['code' => 'EVID', 'name' => 'Fictional evidence test programme', 'is_active' => true]);
        $plan = StudyPlan::create(['program_code' => 'EVID', 'track' => 'Intake A', 'year' => 2027,
            'publication_status' => 'published', 'admission_intake' => 'JAN-2027', 'is_active' => true]);
        $classification = MqaClassification::create(['name' => 'Evidence benchmark core', 'min_credits' => 0]);
        $this->seed();
        $editor = User::factory()->create(['role_id' => 2]);
        foreach ([
            'RU101' => ['Programming Fundamentals', 'variables control flow functions arrays linked lists searching', 'design algorithms implement functions test programs linked lists analyse search complexity'],
            'RU102' => ['Databases', 'relational modelling normalisation SQL JOIN queries', 'design relational schemas construct SQL JOIN queries'],
            'RU103' => ['Programming for Web Systems', 'routing authentication controller templates', 'implement web routing'],
        ] as $code => [$title, $outline, $outcomes]) {
            $module = Module::create(['module_code' => $code, 'module_name' => $title, 'credit_hours' => 3,
                'classification_id' => $classification->id]);
            DB::table('study_plan_module')->insert(['study_plan_id' => $plan->id, 'module_id' => $module->id, 'semester_no' => 1]);
            DB::table('module_mapping_evidence')->insert(['study_plan_id' => $plan->id, 'module_id' => $module->id,
                'outline' => $outline, 'learning_outcomes' => $outcomes, 'source_reference' => 'Fictional catalogue v1', 'updated_by' => $editor->id]);
        }

        $matcher = app(ModuleMappingSuggestions::class);
        $source = ['source_title' => 'Foundations of Data Management', 'source_credits' => 4];
        $this->assertSame([], $matcher->suggest($plan, $source, collect()));
        $reader = app(SyllabusEvidenceReader::class);
        $renamed = $matcher->suggest($plan, $source + $reader->read($this->fixture('harbourvale-syllabus.pdf'), 'pdf'), collect())[0];
        $this->assertSame('RU102', $renamed['code']);
        $this->assertSame(0, $renamed['title_similarity']);
        $this->assertSame(100, $renamed['outline_match']['percent']);
        $this->assertSame(100, $renamed['outcome_match']['percent']);
        $this->assertFalse($renamed['credit_match']);

        $first = $reader->read($this->fixture('northmere-syllabus.docx'), 'docx');
        $second = $reader->read($this->fixture('larkstone-syllabus.docx'), 'docx');
        $primary = ['source_title' => 'Algorithmic Problem Solving', 'source_credits' => 2];
        $standalone = $matcher->suggest($plan, $primary + $first, collect())[0];
        $this->assertSame('RU101', $standalone['code']);
        $this->assertFalse($standalone['credit_match']);
        $this->assertSame(56, $standalone['outline_match']['percent']);
        $this->assertSame(55, $standalone['outcome_match']['percent']);

        $group = $matcher->suggest($plan, $primary + [
            'components' => [['source_title' => 'Applied Data Structures', 'source_credits' => 1]],
            'source_outline' => $first['source_outline']."\n".$second['source_outline'],
            'source_outcomes' => $first['source_outcomes']."\n".$second['source_outcomes'],
        ], collect([['module_id' => $plan->modules->firstWhere('module_code', 'RU101')->id]]))[0];

        $this->assertSame('RU101', $group['code']);
        $this->assertSame(2, $group['source_count']);
        $this->assertSame(3, $group['source_credit_total']);
        $this->assertTrue($group['credit_match']);
        $this->assertFalse($group['precedent']);
        $this->assertSame(80, $group['outline_match']['percent']);
        $this->assertSame(100, $group['outcome_match']['percent']);
    }

    private function reference(): array
    {
        return json_decode(file_get_contents($this->fixture('expected.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    private function fixture(string $file): string
    {
        return __DIR__.'/../Fixtures/document-evidence/'.$file;
    }
}
