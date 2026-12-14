<?php
declare(strict_types=1);

/**
 * Reads pharmacy stock reports without Composer or LibreOffice.
 * CSV uses native PHP. XLSX uses PHP ZipArchive + SimpleXML.
 * Legacy XLS requires the optional SimpleXLS reader (see README).
 */
function normalize_header(string $value): string {
    $v = strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $value)));
    $v = preg_replace('/[^a-z0-9]+/', '', $v) ?? '';
    $aliases = [
        'srno'=>'serial_no','sno'=>'serial_no','serialno'=>'serial_no',
        'companyname'=>'company_name','company'=>'company_name',
        'medicinename'=>'medicine_name','productname'=>'medicine_name',
        'hssn'=>'hsn','hsn'=>'hsn','hsncode'=>'hsn',
        'type'=>'type','saltname'=>'salt_name','salt'=>'salt_name',
        'batchno'=>'batch_no','batchnumber'=>'batch_no',
        'expirydate'=>'expiry_date','expiry'=>'expiry_date',
        'purrate'=>'purchase_rate','purchaserate'=>'purchase_rate',
        'mrp'=>'mrp','rate'=>'sale_rate','salerate'=>'sale_rate',
        'qty'=>'quantity','quantity'=>'quantity','totalstock'=>'total_stock',
        'gst'=>'gst_percent','gstpercent'=>'gst_percent'
    ];
    return $aliases[$v] ?? '';
}
function cell_string($value): string { return trim((string)($value ?? '')); }
function numeric_value($value): ?float {
    $raw = trim((string)($value ?? ''));
    if ($raw === '') return null;
    $clean = str_replace([',','₹','%',' '], '', $raw);
    return is_numeric($clean) ? (float)$clean : null;
}
function parse_expiry($value): ?string {
    $raw = trim((string)($value ?? ''));
    if ($raw === '') return null;
    // Excel date serial (1900 date system).
    if (is_numeric($raw) && (float)$raw > 15000 && (float)$raw < 80000) {
        $days = (int)floor((float)$raw);
        return gmdate('Y-m-d', (int)(($days - 25569) * 86400));
    }
    foreach (['!M-y','!M-Y','!m-y','!m-Y','!M/Y','!m/Y','d-M-Y','d/m/Y','Y-m-d','M-y','M-Y','M/Y'] as $fmt) {
        $date = DateTime::createFromFormat($fmt, $raw);
        if ($date instanceof DateTime) {
            if (str_starts_with($fmt, '!')) $date->setDate((int)$date->format('Y'), (int)$date->format('m'), 1);
            return $date->format('Y-m-d');
        }
    }
    $ts = strtotime($raw);
    return $ts ? date('Y-m-d', $ts) : null;
}
function detect_csv_delimiter(string $line): string {
    $candidates = [',',';',"\t"]; $best = ','; $count = -1;
    foreach ($candidates as $d) {
        $n = count(str_getcsv($line, $d, '"', '\\'));
        if ($n > $count) { $count = $n; $best = $d; }
    }
    return $best;
}
function xlsx_col_index(string $cellRef): int {
    if (!preg_match('/^([A-Z]+)/i', $cellRef, $m)) return 0;
    $n = 0;
    foreach (str_split(strtoupper($m[1])) as $ch) $n = $n * 26 + ord($ch) - 64;
    return $n - 1;
}
function xlsx_rows(string $path): array {
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('XLSX reading needs the PHP ZIP extension. Enable extension=zip in your XAMPP php.ini and restart Apache.');
    }
    if (!function_exists('simplexml_load_string')) {
        throw new RuntimeException('XLSX reading needs the PHP SimpleXML extension. Enable extension=simplexml in your XAMPP php.ini and restart Apache.');
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) throw new RuntimeException('The XLSX file is invalid or cannot be opened.');
    try {
        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sx = @simplexml_load_string($sharedXml);
            if ($sx) {
                foreach ($sx->si as $si) {
                    $value = '';
                    if (isset($si->t)) $value = (string)$si->t;
                    else foreach ($si->r as $run) $value .= (string)$run->t;
                    $shared[] = $value;
                }
            }
        }
        // Resolve the first worksheet through workbook relationships where possible.
        $sheetPath = 'xl/worksheets/sheet1.xml';
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($workbookXml !== false && $relsXml !== false) {
            $wb = @simplexml_load_string($workbookXml);
            $rels = @simplexml_load_string($relsXml);
            if ($wb && $rels && isset($wb->sheets->sheet[0])) {
                $attrs = $wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rid = (string)($attrs['id'] ?? '');
                foreach ($rels->Relationship as $rel) {
                    if ((string)$rel['Id'] === $rid) {
                        $target = ltrim((string)$rel['Target'], '/');
                        $sheetPath = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                        break;
                    }
                }
            }
        }
        $sheetXml = $zip->getFromName($sheetPath);
        if ($sheetXml === false) throw new RuntimeException('The first worksheet could not be found in this XLSX file.');
        $sheet = @simplexml_load_string($sheetXml);
        if (!$sheet) throw new RuntimeException('The XLSX worksheet XML is damaged.');
        $rows = [];
        foreach ($sheet->sheetData->row as $rowNode) {
            $row = [];
            foreach ($rowNode->c as $cell) {
                $ref = (string)$cell['r'];
                $idx = xlsx_col_index($ref);
                $type = (string)$cell['t'];
                $value = '';
                if ($type === 's') {
                    $si = (int)$cell->v;
                    $value = $shared[$si] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = isset($cell->is->t) ? (string)$cell->is->t : '';
                    if ($value === '') foreach ($cell->is->r as $run) $value .= (string)$run->t;
                } else {
                    $value = (string)$cell->v;
                }
                $row[$idx] = $value;
            }
            if ($row) {
                ksort($row);
                $max = max(array_keys($row));
                $dense = [];
                for ($i=0; $i<=$max; $i++) $dense[$i] = $row[$i] ?? '';
                $rows[] = $dense;
            } else {
                $rows[] = [];
            }
        }
        return $rows;
    } finally {
        $zip->close();
    }
}
function workbook_rows(string $path, string $extension): array {
    if ($extension === 'csv') {
        $handle = fopen($path, 'rb');
        if (!$handle) throw new RuntimeException('Could not open the CSV file.');
        $first = fgets($handle);
        if ($first === false) { fclose($handle); throw new RuntimeException('The CSV file is empty.'); }
        $delimiter = detect_csv_delimiter($first);
        rewind($handle);
        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            if (isset($row[0])) $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$row[0]);
            $rows[] = $row;
        }
        fclose($handle);
        return $rows;
    }
    if ($extension === 'xlsx') return xlsx_rows($path);
    if ($extension === 'xls') {
        // Optional standalone reader can be dropped into includes/vendor/ without Composer.
        $readerFile = __DIR__ . '/vendor/SimpleXLS.php';
        if (is_file($readerFile)) {
            require_once $readerFile;
            if (class_exists('\\Shuchkin\\SimpleXLS')) {
                $xls = \Shuchkin\SimpleXLS::parseFile($path);
                if ($xls) return $xls->rows();
                throw new RuntimeException('Could not read this XLS workbook: ' . \Shuchkin\SimpleXLS::parseError());
            }
        }
        throw new RuntimeException('Legacy .xls reading needs the included SimpleXLS reader. Until it is added, open this file in Excel and use Save As → .xlsx or CSV. CSV and .xlsx uploads do not need LibreOffice.');
    }
    throw new RuntimeException('Unsupported file type. Please upload .xls, .xlsx or .csv.');
}
function parse_stock_workbook(string $path, ?string $extension = null): array {
    $extension = strtolower($extension ?: pathinfo($path, PATHINFO_EXTENSION));
    $allRows = workbook_rows($path, $extension);
    $headerRow = null; $map = [];
    for ($i=0; $i<min(count($allRows),50); $i++) {
        $candidate = [];
        foreach (($allRows[$i] ?? []) as $index=>$value) {
            $key = normalize_header(cell_string($value));
            if ($key !== '') $candidate[$key] = $index;
        }
        if (isset($candidate['medicine_name']) && (isset($candidate['serial_no']) || isset($candidate['mrp']) || isset($candidate['sale_rate']))) {
            $headerRow = $i; $map = $candidate; break;
        }
    }
    if ($headerRow === null) throw new RuntimeException('Could not find the medicine column headings. Please check that the report contains a Medicine Name column.');
    $store = ['name'=>'','address'=>'','phone'=>''];
    for ($i=0; $i<$headerRow; $i++) {
        $cells = $allRows[$i] ?? [];
        if ($store['name'] === '' && !empty($cells[0])) {
            $candidateName = cell_string($cells[0]);
            if (stripos($candidateName, 'complete medicine report') === false) $store['name'] = $candidateName;
        }
        foreach ($cells as $cellIndex => $cell) {
            $line = cell_string($cell);
            if (preg_match('/address\s*:\s*(.*)$/i', $line, $m)) {
                $addressParts = [$m[1]];
                // A CSV export may split an unquoted address at its commas.
                for ($j = $cellIndex + 1; $j < count($cells); $j++) {
                    $next = cell_string($cells[$j]);
                    if (preg_match('/phone\s*:/i', $next)) break;
                    $addressParts[] = $next;
                }
                $store['address'] = trim(implode(', ', array_filter($addressParts, static fn($v) => trim($v) !== '' && trim($v) !== '-')), " ,-\t");
            }
            if (preg_match('/phone\s*:\s*(?:phone\s*no\.?\s*)?([+0-9][+0-9\s()-]*)/i', $line, $m)) $store['phone'] = trim($m[1]);
            elseif (preg_match('/phone\s*no\.?\s*[:.]?\s*([+0-9][+0-9\s()-]*)/i', $line, $m)) $store['phone'] = trim($m[1]);
        }
    }
    $rows = [];
    $allowed = ['serial_no','company_name','medicine_name','hsn','type','salt_name','batch_no','expiry_date','purchase_rate','mrp','sale_rate','quantity','total_stock','gst_percent'];
    for ($i=$headerRow+1; $i<count($allRows); $i++) {
        $cells = $allRows[$i] ?? [];
        $item = [];
        foreach ($allowed as $field) {
            $v = isset($map[$field]) ? ($cells[$map[$field]] ?? '') : '';
            $item[$field] = in_array($field, ['serial_no','medicine_name','company_name','hsn','type','salt_name','batch_no'], true) ? cell_string($v) : numeric_value($v);
        }
        $item['expiry_date'] = isset($map['expiry_date']) ? parse_expiry($cells[$map['expiry_date']] ?? '') : null;
        if ($item['medicine_name'] === '') continue;
        if (preg_match('/^(total stock value|authorized signatory|grand total|total)$/i', $item['medicine_name'])) continue;
        $rows[] = $item;
    }
    if (!$rows) throw new RuntimeException('No medicine rows were found in this workbook.');
    return ['store'=>$store, 'rows'=>$rows, 'header_row'=>$headerRow+1];
}
