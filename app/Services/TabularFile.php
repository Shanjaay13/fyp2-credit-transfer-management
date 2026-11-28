<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use ZipArchive;

class TabularFile
{
    /** Read UTF-8 CSV and the first worksheet of XLSX without evaluating formulas. */
    public static function openCsv(string $path, bool $rectangular = true)
    {
        $handle = fopen($path, 'rb');
        $signature = fread($handle, 4);
        rewind($handle);
        if (str_starts_with($signature, "PK")) {
            fclose($handle);
            $rows = self::xlsxRows($path);
        } else {
            if ($signature === "\xd0\xcf\x11\xe0") self::invalid('Save legacy .xls files as .xlsx or CSV before importing.');
            $rows = [];
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if (count($rows) >= 10000) self::invalid('Imports are limited to 10,000 rows.');
                $rows[] = $row;
            }
            fclose($handle);
        }
        if (!$rows) self::invalid('The uploaded file contains no rows.');
        $rows[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $rows[0][0] ?? '');
        if ($rectangular) {
            $count = count($rows[0]);
            foreach ($rows as $i => &$row) {
                if (count($row) === 1 && trim($row[0] ?? '') === '') continue;
                if (count($row) > $count) self::invalid('Row '.($i + 1).' has more columns than the header. No rows were imported.');
                $row = array_pad($row, $count, '');
            }
            unset($row);
        }
        $csv = fopen('php://temp', 'w+');
        foreach ($rows as $row) fputcsv($csv, $row, ',', '"', '');
        rewind($csv);
        return $csv;
    }

    private static function xlsxRows(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) self::invalid('Unable to open the Excel workbook.');
        try {
            $total = 0;
            for ($i=0; $i<$zip->numFiles; $i++) {
                $total += $zip->statIndex($i)['size'];
                if ($total > 40 * 1024 * 1024) self::invalid('The expanded workbook is too large.');
            }
            $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if (!$xml) self::invalid('The workbook must contain a first worksheet.');
            $shared = [];
            if ($strings = $zip->getFromName('xl/sharedStrings.xml')) {
                foreach (self::xml($strings)->xpath('//*[local-name()="si"]') as $entry) {
                    $shared[] = implode('', array_map('strval', $entry->xpath('.//*[local-name()="t"]')));
                }
            }
            $rows = [];
            foreach (self::xml($xml)->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') as $row) {
                if (count($rows) >= 10000) self::invalid('Imports are limited to 10,000 rows.');
                $values = [];
                foreach ($row->xpath('./*[local-name()="c"]') as $cell) {
                    $ref = preg_replace('/\d+/', '', (string) $cell['r']);
                    $col = 0;
                    foreach (str_split($ref) as $letter) $col = $col * 26 + ord($letter) - 64;
                    if ($col < 1 || $col > 256) self::invalid('The workbook has unsupported column references.');
                    while (count($values) < $col) $values[] = '';
                    if ($cell->xpath('./*[local-name()="f"]')) self::invalid('Replace formulas with their values before importing.');
                    $type = (string) $cell['t'];
                    $v = $cell->xpath('./*[local-name()="v"]');
                    $value = $type === 'inlineStr' ? implode('', array_map('strval', $cell->xpath('.//*[local-name()="t"]'))) : (string) ($v[0] ?? '');
                    $values[$col - 1] = $type === 's' ? ($shared[(int) $value] ?? '') : $value;
                }
                $rows[] = $values ?: [''];
            }
            return $rows;
        } finally {
            $zip->close();
        }
    }

    private static function xml(string $xml): \SimpleXMLElement
    {
        if (stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) self::invalid('Workbook XML contains unsupported declarations.');
        $previous = libxml_use_internal_errors(true);
        try {
            $result = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET);
            if ($result === false) self::invalid('The Excel workbook contains invalid XML.');
            return $result;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private static function invalid(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
