<?php
/**
 * SimpleXlsxReader — Zero-dependency .xlsx + CSV reader
 * Uses native PHP ZipArchive + SimpleXML only.
 * No Composer, no PhpSpreadsheet needed.
 */

class SimpleXlsxReader
{
    public static function read(string $path, string $ext = ''): array
    {
        $ext = strtolower($ext ?: pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($ext, ['xlsx', 'xlsm'])) {
            return self::readXlsx($path);
        }
        if (in_array($ext, ['csv', 'xls', 'txt'])) {
            return self::readCsv($path);
        }
        throw new Exception("Unsupported file type: .{$ext}");
    }

    public static function readXlsx(string $path): array
    {
        if (!class_exists('ZipArchive')) {
            throw new Exception('PHP ZipArchive extension is not enabled. Enable "extension=zip" in php.ini and restart Apache.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new Exception('Cannot open XLSX file (invalid or corrupted). Try re-saving from Excel.');
        }

        // 1. Read shared strings
        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $ss = @simplexml_load_string($ssXml);
            if ($ss) {
                foreach ($ss->si as $si) {
                    $text = '';
                    if (isset($si->t)) $text .= (string)$si->t;
                    if (isset($si->r)) {
                        foreach ($si->r as $run) $text .= (string)$run->t;
                    }
                    $sharedStrings[] = $text;
                }
            }
        }

        // 2. Find worksheet
        $sheetPath = 'xl/worksheets/sheet1.xml';
        if ($zip->locateName($sheetPath) === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
                    $sheetPath = $name;
                    break;
                }
            }
        }

        $sheetXml = $zip->getFromName($sheetPath);
        $zip->close();

        if ($sheetXml === false) {
            throw new Exception('No worksheet found in XLSX file.');
        }

        $xml = @simplexml_load_string($sheetXml);
        if (!$xml) {
            throw new Exception('Cannot parse worksheet XML.');
        }

        // 3. Iterate rows
        $rows = [];
        $maxCol = 0;

        foreach ($xml->sheetData->row as $row) {
            $rowData = [];
            $currentCol = 0;

            foreach ($row->c as $cell) {
                $ref = (string)$cell['r'];
                preg_match('/^([A-Z]+)/', $ref, $m);
                $colLetter = $m[1] ?? 'A';
                $colIndex = self::colLetterToIndex($colLetter);

                while ($currentCol < $colIndex) {
                    $rowData[$currentCol] = '';
                    $currentCol++;
                }

                $type = (string)$cell['t'];
                $value = '';

                if ($type === 's') {
                    $idx = (int)$cell->v;
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = (string)($cell->is->t ?? '');
                } elseif ($type === 'str') {
                    $value = (string)$cell->v;
                } else {
                    $value = (string)$cell->v;
                }

                $rowData[$currentCol] = trim($value);
                $currentCol++;
            }

            $maxCol = max($maxCol, count($rowData));
            $rows[] = $rowData;
        }

        foreach ($rows as &$r) {
            while (count($r) < $maxCol) $r[] = '';
        }
        unset($r);

        return $rows;
    }

    public static function readCsv(string $path): array
    {
        $rows = [];
        if (($h = fopen($path, 'r')) === false) {
            throw new Exception('Cannot open file.');
        }

        $firstLine = '';
        while (($line = fgets($h)) !== false) {
            $line = trim($line);
            if ($line !== '') { $firstLine = $line; break; }
        }
        rewind($h);

        $delims = [',' => 0, "\t" => 0, ';' => 0, '|' => 0];
        foreach ($delims as $d => $_) $delims[$d] = substr_count($firstLine, $d);
        arsort($delims);
        $delim = array_key_first($delims);

        while (($row = fgetcsv($h, 0, $delim)) !== false) {
            $joined = implode('', array_map('trim', $row));
            if ($joined === '') continue;
            $rows[] = array_map(fn($v) => trim((string)$v), $row);
        }
        fclose($h);

        return $rows;
    }

    private static function colLetterToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $num = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $num = $num * 26 + (ord($letters[$i]) - 64);
        }
        return $num - 1;
    }
}