<?php

namespace Tests\Feature;

use App\Services\CurriculumWorkbookReader;
use App\Services\TranscriptReader;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TranscriptReaderTest extends TestCase
{
    public function test_it_preserves_original_values_and_flags_ambiguous_rows(): void
    {
        $this->mock(CurriculumWorkbookReader::class)->shouldReceive('read')->once()->with('test.pdf', 'pdf')
            ->andReturn([['rows' => [
                ['Prior', 'Prior module', 'Credits', 'Original'],
                ['code', 'grade'],
                ['ABC101', 'Programming', '3', 'B+'],
                ['ABC102', 'Statistics', '4', ''],
                ['ABC103', 'Incomplete row layout', '3'],
                ['Course title', 'Final grade', 'Course code', 'Credits'],
                ['Programming', 'A-', 'ABC101', '3,5'],
                ['Design', 'Listed elsewhere', 'ABC200', '0'],
            ]]]);

        $result = app(TranscriptReader::class)->read('test.pdf');
        $this->assertSame(1, $result['skipped']);
        $this->assertCount(4, $result['rows']);
        $this->assertSame('B+', $result['rows'][0]['source_grade']);
        $this->assertSame(['Grade'], $result['rows'][1]['missing']);
        $this->assertSame(3.5, $result['rows'][2]['source_credits']);
        $this->assertTrue($result['rows'][0]['repeated']);
        $this->assertTrue($result['rows'][2]['repeated']);
        $this->assertSame(['Credits', 'Grade'], $result['rows'][3]['missing']);
        $this->assertArrayNotHasKey('module_id', $result['rows'][0]);
        $this->assertArrayNotHasKey('exempted_credits', $result['rows'][0]);
    }

    public function test_it_rejects_layouts_without_identifiable_credit_and_grade_columns(): void
    {
        $this->mock(CurriculumWorkbookReader::class)->shouldReceive('read')->once()
            ->andReturn([['rows' => [
                ['Subject code', 'Subject title', 'Credits earned'],
                ['ABC101', 'Programming', '3'],
            ]]]);

        $this->expectException(ValidationException::class);
        app(TranscriptReader::class)->read('test.pdf');
    }
}
