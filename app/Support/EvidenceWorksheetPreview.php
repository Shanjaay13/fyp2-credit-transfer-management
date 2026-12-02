<?php

namespace App\Support;

class EvidenceWorksheetPreview
{
    private const ROWS = 150;
    private const COLUMNS = 32;

    public static function layout(array $sheet): array
    {
        $rowLimit = (array_key_first($sheet['rows']) ?? 0) + self::ROWS - 1;
        $source = array_filter($sheet['rows'], fn ($row) => $row <= $rowLimit, ARRAY_FILTER_USE_KEY);
        $values = array_map(fn ($row) => array_filter($row, fn ($value, $column) =>
            $column < self::COLUMNS && $value !== '', ARRAY_FILTER_USE_BOTH), $source);
        $populated = array_filter($values);
        if (! $populated) {
            return ['name' => $sheet['name'], 'rows' => [], 'widths' => []];
        }

        $first = min(array_keys($populated));
        $last = max(array_keys($populated));
        $lastColumn = max(array_map(fn ($row) => max(array_keys($row)), $populated));
        $merges = [];
        foreach ($sheet['merges'] as $range) {
            if (! preg_match('/^([A-Z]+)([1-9]\d*):([A-Z]+)([1-9]\d*)$/', $range, $match)) {
                continue;
            }
            $row = (int) $match[2] - 1;
            $column = self::columnIndex($match[1]);
            $bottom = min($rowLimit, (int) $match[4] - 1);
            $right = min(self::COLUMNS - 1, self::columnIndex($match[3]));
            if ($row > $bottom || $column > $right) {
                continue;
            }
            if (isset($populated[$row][$column])) {
                $last = max($last, $bottom);
                $lastColumn = max($lastColumn, $right);
            }
            $merges[] = [$row, $column, $bottom, $right];
        }

        $anchors = [];
        $covered = [];
        foreach ($merges as [$row, $column, $bottom, $right]) {
            if ($row < $first || $row > $last || $column > $lastColumn) {
                continue;
            }
            $bottom = min($bottom, $last);
            $right = min($right, $lastColumn);
            $anchors[$row][$column] = [$bottom - $row + 1, $right - $column + 1];
            for ($r = $row; $r <= $bottom; $r++) {
                for ($c = $column; $c <= $right; $c++) {
                    if ($r !== $row || $c !== $column) {
                        $covered[$r][$c] = true;
                    }
                }
            }
        }

        $widths = array_fill(0, $lastColumn + 1, 10);
        foreach ($sheet['columns'] as $col) {
            for ($column = max(0, $col['min'] - 1); $column < min(count($widths), $col['max']); $column++) {
                $widths[$column] = max(5, min(36, $col['width']));
            }
        }

        $rows = [];
        for ($row = $first; $row <= $last; $row++) {
            $cells = [];
            $content = $values[$row] ?? [];
            for ($column = 0; $column <= $lastColumn;) {
                if (isset($covered[$row][$column])) {
                    $column++;
                    continue;
                }
                $value = $content[$column] ?? '';
                [$height, $width] = $anchors[$row][$column] ?? [1, 1];
                // Sparse form rows often use Excel's overflow into neighbouring empty cells.
                if ($value !== '' && count($content) <= 4 && ! isset($anchors[$row][$column])) {
                    while ($column + $width <= $lastColumn && ! isset($content[$column + $width])
                        && ! isset($anchors[$row][$column + $width]) && ! isset($covered[$row][$column + $width])) {
                        $width++;
                    }
                }
                if ($width === 1 && $value !== '') {
                    $longest = max(array_map(mb_strlen(...), preg_split('/\s+/u', $value)));
                    $widths[$column] = max($widths[$column], min(18, $longest + 5));
                }
                $cells[] = ['value' => $value, 'height' => $height, 'width' => $width,
                    'wide' => $value !== '' && $column === 0 && $width >= 5 && count($content) === 1];
                $column += $width;
            }
            $rows[] = $cells;
        }

        return ['name' => $sheet['name'], 'rows' => $rows, 'widths' => $widths];
    }

    private static function columnIndex(string $letters): int
    {
        $index = 0;
        foreach (str_split($letters) as $letter) {
            $index = $index * 26 + ord($letter) - 64;
        }

        return $index - 1;
    }
}
