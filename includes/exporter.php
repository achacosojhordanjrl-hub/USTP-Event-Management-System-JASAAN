<?php
// Dependency-free CSV / XLSX / PDF export for the attendance table (port of AttendanceExporter.java).

function export_csv(array $headers, array $rows): string {
    $f = fopen('php://temp', 'r+');
    fwrite($f, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel opens it correctly
    fputcsv($f, $headers);
    foreach ($rows as $r) {
        // Guard against spreadsheet formula injection.
        $r = array_map(function ($c) { $c = (string)$c; return ($c !== '' && strpos('=+-@', $c[0]) !== false) ? "'" . $c : $c; }, $r);
        fputcsv($f, $r);
    }
    rewind($f);
    $out = stream_get_contents($f);
    fclose($f);
    return $out;
}

function xlsx_col(int $n): string { $s = ''; while ($n > 0) { $r = ($n - 1) % 26; $s = chr(65 + $r) . $s; $n = intdiv($n - 1, 26); } return $s; }
function xml_esc(string $s): string { return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Returns the .xlsx file bytes. Requires PHP's zip extension. */
function export_xlsx(array $headers, array $rows): string {
    if (!class_exists('ZipArchive')) { throw new RuntimeException('XLSX export needs the PHP zip extension. Use CSV or PDF instead.'); }
    $sheet = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
    $all = array_merge([$headers], $rows);
    foreach ($all as $ri => $cells) {
        $sheet .= '<row r="' . ($ri + 1) . '">';
        foreach (array_values($cells) as $ci => $c) {
            $sheet .= '<c r="' . xlsx_col($ci + 1) . ($ri + 1) . '" t="inlineStr"><is><t xml:space="preserve">' . xml_esc((string)$c) . '</t></is></c>';
        }
        $sheet .= '</row>';
    }
    $sheet .= '</sheetData></worksheet>';
    $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
    $z = new ZipArchive();
    $z->open($tmp, ZipArchive::OVERWRITE);
    $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
    $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Attendance" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
    $z->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $z->close();
    $bytes = file_get_contents($tmp);
    unlink($tmp);
    return $bytes;
}

function pdf_str(string $s): string {
    $c = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
    if ($c === false) { $c = preg_replace('/[^\x20-\x7E]/', '?', $s); }
    return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $c);
}
function pdf_text(float $x, float $y, float $size, string $s, bool $bold = false, ?float $maxW = null): string {
    if ($maxW !== null) {
        $max = max(1, (int)floor($maxW / ($size * 0.5)));
        if (strlen($s) > $max) { $s = substr($s, 0, max(1, $max - 1)) . '.'; }
    }
    return sprintf("BT /%s %.1f Tf %.2f %.2f Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, $x, $y, pdf_str($s));
}

/** Plain black-and-white landscape A4 table, paginated. Returns PDF bytes. */
function export_pdf(array $headers, array $rows, string $title, string $subtitle = ''): string {
    $pageW = 842; $pageH = 595; $left = 30; $top = 550; $bottom = 40; $tableW = $pageW - 60; $rowH = 20; $headH = 25;
    $weights = []; $total = 0;
    foreach ($headers as $h) {
        $l = strtolower($h);
        $w = strpos($l, 'name') !== false ? 1.55 : (strpos($l, 'date') !== false ? 1.45 : (strpos($l, 'event') !== false ? 1.35 :
             (strpos($l, 'student') !== false ? 1.0 : (strpos($l, 'program') !== false ? 0.85 : (strpos($l, 'section') !== false ? 0.7 : 0.8)))));
        $weights[] = $w; $total += $w;
    }
    $widths = array_map(function ($w) use ($tableW, $total) { return $tableW * $w / $total; }, $weights);

    $pages = []; $i = 0; $n = count($rows);
    do {
        $c = pdf_text($left, 574, 13, $title, true);
        if ($subtitle !== '') { $c .= pdf_text($left, 558, 8, $subtitle); }
        $y = $top;
        $c .= "0 G 0.6 w $left $y m " . ($left + $tableW) . " $y l S\n";
        $x = $left;
        foreach ($headers as $ci => $h) {
            $c .= pdf_text($x + 4, $y - 16, 8, $h, true, $widths[$ci] - 8);
            $c .= "0 G 0.6 w $x $y m $x " . ($y - $headH) . " l S\n";
            $x += $widths[$ci];
        }
        $c .= "0 G 0.6 w " . ($left + $tableW) . " $y m " . ($left + $tableW) . " " . ($y - $headH) . " l S\n";
        $y -= $headH;
        $c .= "0 G 0.6 w $left $y m " . ($left + $tableW) . " $y l S\n";
        if ($n === 0) {
            $c .= pdf_text($left + 5, $y - 16, 8, 'No students with Present attendance.');
        }
        while ($i < $n && $y - $rowH >= $bottom) {
            $x = $left;
            foreach (array_values($rows[$i]) as $ci => $cell) {
                $c .= pdf_text($x + 4, $y - 14, 8, (string)$cell, false, $widths[$ci] - 8);
                $c .= "0 G 0.6 w $x $y m $x " . ($y - $rowH) . " l S\n";
                $x += $widths[$ci];
            }
            $c .= "0 G 0.6 w " . ($left + $tableW) . " $y m " . ($left + $tableW) . " " . ($y - $rowH) . " l S\n";
            $y -= $rowH;
            $c .= "0 G 0.6 w $left $y m " . ($left + $tableW) . " $y l S\n";
            $i++;
        }
        $pages[] = $c;
    } while ($i < $n);

    $objs = [];
    $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $kids = [];
    $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
    $next = 5; $count = count($pages);
    foreach ($pages as $pi => $content) {
        $content .= pdf_text($pageW / 2 - 20, 20, 8, 'Page ' . ($pi + 1) . ' of ' . $count);
        $pageObj = $next++; $contentObj = $next++;
        $kids[] = $pageObj . ' 0 R';
        $objs[$pageObj] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $pageW $pageH] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents $contentObj 0 R >>";
        $objs[$contentObj] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . 'endstream';
    }
    $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $count . ' >>';
    ksort($objs);
    $out = "%PDF-1.4\n"; $offsets = [];
    foreach ($objs as $num => $body) { $offsets[$num] = strlen($out); $out .= $num . " 0 obj\n" . $body . "\nendobj\n"; }
    $xref = strlen($out);
    $max = max(array_keys($objs));
    $out .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
    for ($k = 1; $k <= $max; $k++) { $out .= sprintf("%010d 00000 n \n", $offsets[$k]); }
    $out .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    return $out;
}
