<?php

namespace App\Services;

use App\Models\Incident;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use ZipArchive;

class AdminIncidentReportXlsxExporter
{
    public function __construct(private readonly AdminIncidentReportExportFormatter $formatter) {}

    /** @param array<string, mixed> $report
     *  @param Builder<Incident> $incidents
     */
    public function download(array $report, Builder $incidents): BinaryFileResponse
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZIP extension is required for XLSX export.');
        }

        $archivePath = tempnam(sys_get_temp_dir(), 'resqlink-xlsx-');
        $worksheetPath = tempnam(sys_get_temp_dir(), 'resqlink-records-');
        if ($archivePath === false || $worksheetPath === false) {
            if ($archivePath !== false) {
                @unlink($archivePath);
            }
            if ($worksheetPath !== false) {
                @unlink($worksheetPath);
            }
            throw new RuntimeException('Could not create temporary XLSX files.');
        }

        try {
            $recordCount = (clone $incidents)->count();
            $this->writeIncidentWorksheet($worksheetPath, $incidents, $recordCount, $report);
            $this->writeArchive($archivePath, $worksheetPath, $report);
        } catch (Throwable $exception) {
            @unlink($archivePath);
            @unlink($worksheetPath);
            throw $exception;
        }

        @unlink($worksheetPath);

        return response()->download(
            $archivePath,
            $this->formatter->filename($report, 'xlsx'),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        )->deleteFileAfterSend(true);
    }

    /** @param array<string, mixed> $report */
    private function writeArchive(string $archivePath, string $worksheetPath, array $report): void
    {
        $logoPath = public_path('images/resqlink-logo-white.png');
        $zip = new ZipArchive;
        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create XLSX archive.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rootRelationships());
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationships());
        $zip->addFromString('xl/styles.xml', $this->styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->summaryWorksheet($report));
        $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $this->summaryRelationships());
        $zip->addFile($worksheetPath, 'xl/worksheets/sheet2.xml');
        if (is_file($logoPath)) {
            $zip->addFile($logoPath, 'xl/media/resqlink-logo-white.png');
            $zip->addFromString('xl/drawings/drawing1.xml', $this->logoDrawing());
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', $this->logoRelationships());
        }
        if (! $zip->close()) {
            throw new RuntimeException('Could not finish XLSX archive.');
        }
    }

    /** @param array<string, mixed> $report */
    private function summaryWorksheet(array $report): string
    {
        $rows = [];
        $merges = [];
        $bars = [];
        $this->mergedRow($rows, $merges, 1, 1, 2, '', 1);
        $this->mergedRow($rows, $merges, 1, 3, 8, 'ResQLink System Report', 1);
        $this->mergedRow($rows, $merges, 2, 1, 8, $this->formatter->reportTitle($report['reportType']), 2);
        $this->metaRow($rows, $merges, 4, 'Report type', $this->formatter->reportTitle($report['reportType']), 'Reporting period', $this->formatter->periodLabel($report['period']));
        $this->metaRow($rows, $merges, 5, 'Start date', $report['startDate']->format('Y-m-d'), 'End date', $report['endDate']->format('Y-m-d'));
        $this->metaRow($rows, $merges, 6, 'Generated', $this->formatter->generatedAt()->format('Y-m-d H:i').' Asia/Manila', 'Time zone', 'Asia/Manila');
        $filterSummary = collect($this->formatter->filters($report))
            ->map(fn ($filter) => $filter['label'].': '.$filter['value'])->implode(' | ');
        $this->mergedRow($rows, $merges, 7, 1, 2, 'Applied filters', 5);
        $this->mergedRow($rows, $merges, 7, 3, 8, $filterSummary !== '' ? $filterSummary : 'None', 6);

        $metrics = [
            ['Total Incidents', $report['incidentCounts']['total']],
            ['Active Incidents', $report['incidentCounts']['active']],
            ['Received Incidents', $report['incidentCounts']['received']],
            ['Dispatched Incidents', $report['incidentCounts']['dispatched']],
            ['Completed Incidents', $report['incidentCounts']['completed']],
            ['Archived Incidents', $report['incidentCounts']['archived']],
            ['Average Time to Receive', $report['responseMetrics']['avgReceiveMinutes'] === null ? 'N/A' : $report['responseMetrics']['avgReceiveMinutes'].' min'],
            ['Average Time to Dispatch', $report['responseMetrics']['avgDispatchMinutes'] === null ? 'N/A' : $report['responseMetrics']['avgDispatchMinutes'].' min'],
            ['Average Time to Complete', $report['responseMetrics']['avgCompleteMinutes'] === null ? 'N/A' : $report['responseMetrics']['avgCompleteMinutes'].' min'],
        ];
        $metricColumns = [[1, 2], [4, 5], [7, 8]];
        foreach ($metrics as $index => [$label, $value]) {
            $row = 9 + (intdiv($index, 3) * 2);
            [$start, $end] = $metricColumns[$index % 3];
            $this->mergedRow($rows, $merges, $row, $start, $end, $label, 7);
            $this->mergedRow($rows, $merges, $row + 1, $start, $end, $value, 8);
        }

        $panels = [
            ['Incidents by Category', $report['byCategory'], 1, 2],
            ['Incidents by Status', $report['byStatus'], 4, 5],
            ['Incidents by Severity', $report['bySeverity'], 7, 8],
        ];
        $distributionEnd = 15;
        foreach ($panels as [$title, $values, $start, $end]) {
            $this->distributionPanel($rows, $merges, $bars, 15, $start, $end, $title, $values, 'FF5A0006');
            $distributionEnd = max($distributionEnd, 17 + max(0, count($values) - 1));
        }

        $secondaryPanels = [
            ['Incident Trends by '.$this->trendUnit($report['period']), $this->trendRows($report), 1, 2],
            ['Incidents by Barangay', $report['byBarangay'], 4, 5],
            ['Dispatches by Response Team', $report['byTeam'], 7, 8],
        ];
        $secondaryStart = $distributionEnd + 3;
        foreach ($secondaryPanels as [$title, $values, $start, $end]) {
            $this->distributionPanel($rows, $merges, $bars, $secondaryStart, $start, $end, $title, $values, 'FFF37100');
        }

        $lastRow = max(array_keys($rows));
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<dimension ref="A1:H'.$lastRow.'"/><sheetViews><sheetView workbookViewId="0"><pane ySplit="2" topLeftCell="A3" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="20"/><cols><col min="1" max="1" width="27" customWidth="1"/><col min="2" max="2" width="16" customWidth="1"/><col min="3" max="3" width="3" customWidth="1"/><col min="4" max="4" width="27" customWidth="1"/><col min="5" max="5" width="16" customWidth="1"/><col min="6" max="6" width="3" customWidth="1"/><col min="7" max="7" width="27" customWidth="1"/><col min="8" max="8" width="16" customWidth="1"/></cols>'
            .'<sheetData>'.$this->rowsXml($rows).'</sheetData>'.$this->mergeXml($merges).$this->dataBars($bars)
            .'<drawing r:id="rId1"/><pageMargins left="0.25" right="0.25" top="0.5" bottom="0.5" header="0.2" footer="0.2"/><pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>';

        return $xml;
    }

    /** @param array<string, mixed> $report */
    private function writeIncidentWorksheet(string $path, Builder $incidents, int $count, array $report): void
    {
        $stream = fopen($path, 'wb');
        if ($stream === false) {
            throw new RuntimeException('Could not write Incident Records worksheet.');
        }

        $lastRow = max(3, $count + 3);
        fwrite($stream, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><dimension ref="A1:H'.$lastRow.'"/>'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="21"/><cols><col min="1" max="1" width="17" customWidth="1"/><col min="2" max="2" width="23" customWidth="1"/><col min="3" max="3" width="25" customWidth="1"/><col min="4" max="4" width="22" customWidth="1"/><col min="5" max="5" width="13" customWidth="1"/><col min="6" max="6" width="22" customWidth="1"/><col min="7" max="7" width="19" customWidth="1"/><col min="8" max="8" width="17" customWidth="1"/></cols><sheetData>');
        $titleCells = array_fill(1, 8, ['', 1]);
        $titleCells[1] = ['ResQLink System Report', 1];
        fwrite($stream, $this->rowXml(1, $titleCells, 34));
        $subtitleCells = array_fill(1, 8, ['', 2]);
        $subtitleCells[1] = [$this->formatter->reportTitle($report['reportType']).' | '.$report['startDate']->format('Y-m-d').' to '.$report['endDate']->format('Y-m-d').' | Asia/Manila', 2];
        fwrite($stream, $this->rowXml(2, $subtitleCells, 25));
        $headers = ['Incident ID', 'Date Reported', 'Reporter', 'Category', 'Persons', 'Barangay', 'Status', 'Severity'];
        $headerCells = [];
        foreach ($headers as $index => $header) {
            $headerCells[$index + 1] = [$header, 4];
        }
        fwrite($stream, $this->rowXml(3, $headerCells, 27));

        $rowNumber = 4;
        $incidents->chunkById(500, function ($batch) use ($stream, &$rowNumber): void {
            foreach ($batch as $incident) {
                $record = $this->formatter->incidentRecord($incident);
                $baseStyle = $rowNumber % 2 === 0 ? 9 : 10;
                $cells = [
                    1 => [$record['id'], $baseStyle],
                    2 => [$record['dateReported'] ? $this->excelDate($record['dateReported']) : '', $record['dateReported'] ? ($baseStyle === 9 ? 11 : 12) : $baseStyle],
                    3 => [$record['reporter'], $baseStyle],
                    4 => [$record['category'], $baseStyle],
                    5 => [$record['persons'], is_numeric($record['persons']) ? ($baseStyle === 9 ? 13 : 14) : $baseStyle],
                    6 => [$record['barangay'], $baseStyle],
                    7 => [$record['status'], $baseStyle],
                    8 => [$record['severity'], $baseStyle],
                ];
                fwrite($stream, $this->rowXml($rowNumber++, $cells, 22));
            }
        }, 'incidents.id', 'id');

        $lastDataRow = max(3, $rowNumber - 1);
        fwrite($stream, '</sheetData><autoFilter ref="A3:H'.$lastDataRow.'"/><mergeCells count="2"><mergeCell ref="A1:H1"/><mergeCell ref="A2:H2"/></mergeCells>');
        fwrite($stream, $this->recordConditionalFormatting($lastDataRow));
        fwrite($stream, '<pageMargins left="0.25" right="0.25" top="0.5" bottom="0.5" header="0.2" footer="0.2"/><pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>');
        fclose($stream);
    }

    /** @param array<int, array<int, array{mixed, int}>> $rows */
    private function rowsXml(array $rows): string
    {
        $xml = '';
        foreach ($rows as $rowNumber => $cells) {
            $xml .= $this->rowXml((int) $rowNumber, $cells, $rowNumber === 1 ? 32 : null);
        }

        return $xml;
    }

    /** @param array<int, array{mixed, int}> $cells */
    private function rowXml(int $rowNumber, array $cells, ?int $height = null): string
    {
        ksort($cells);
        $xml = '<row r="'.$rowNumber.'"'.($height ? ' ht="'.$height.'" customHeight="1"' : '').'>';
        foreach ($cells as $column => [$value, $style]) {
            $reference = $this->column((int) $column).$rowNumber;
            $styleAttribute = ' s="'.$style.'"';
            if (is_int($value) || is_float($value)) {
                $xml .= '<c r="'.$reference.'"'.$styleAttribute.'><v>'.$value.'</v></c>';
            } else {
                $xml .= '<c r="'.$reference.'"'.$styleAttribute.' t="inlineStr"><is><t xml:space="preserve">'.$this->xml((string) $value).'</t></is></c>';
            }
        }

        return $xml.'</row>';
    }

    /** @param array<int, array<int, array{mixed, int}>> $rows
     *  @param list<string> $merges
     */
    private function mergedRow(array &$rows, array &$merges, int $row, int $start, int $end, mixed $value, int $style, ?int $valueColumn = null): void
    {
        for ($column = $start; $column <= $end; $column++) {
            $rows[$row][$column] = [$column === ($valueColumn ?? $start) ? $value : '', $style];
        }
        if ($start !== $end) {
            $merges[] = $this->column($start).$row.':'.$this->column($end).$row;
        }
    }

    /** @param array<int, array<int, array{mixed, int}>> $rows
     *  @param list<string> $merges
     */
    private function metaRow(array &$rows, array &$merges, int $row, string $leftLabel, string $leftValue, string $rightLabel, string $rightValue): void
    {
        $this->mergedRow($rows, $merges, $row, 1, 1, $leftLabel, 5);
        $this->mergedRow($rows, $merges, $row, 2, 4, $leftValue, 6);
        $this->mergedRow($rows, $merges, $row, 5, 5, $rightLabel, 5);
        $this->mergedRow($rows, $merges, $row, 6, 8, $rightValue, 6);
    }

    /** @param array<int, array<int, array{mixed, int}>> $rows
     *  @param list<string> $merges
     *  @param list<array{range: string, color: string}> $bars
     */
    private function distributionPanel(array &$rows, array &$merges, array &$bars, int $startRow, int $startColumn, int $endColumn, string $title, iterable $values, string $barColor): void
    {
        $this->mergedRow($rows, $merges, $startRow, $startColumn, $endColumn, $title, 3);
        $labelColumn = $startColumn;
        $countColumn = $startColumn + 1;
        $rows[$startRow + 1][$labelColumn] = ['Name', 4];
        $rows[$startRow + 1][$countColumn] = ['Total', 4];
        $count = 0;
        foreach ($values as $value) {
            $row = $startRow + 2 + $count;
            if (is_array($value)) {
                [$label, $total] = [$value['label'], $value['total']];
            } else {
                [$label, $total] = [$value->label ?? $value['date'] ?? '', $value->total ?? 0];
            }
            $style = $count % 2 === 0 ? 9 : 10;
            $rows[$row][$labelColumn] = [(string) $label, $style];
            $rows[$row][$countColumn] = [(int) $total, 13 + ($count % 2)];
            $count++;
        }
        if ($count === 0) {
            $rows[$startRow + 2][$labelColumn] = ['No data', 9];
            $rows[$startRow + 2][$countColumn] = [0, 13];
            $count = 1;
        }
        $bars[] = [
            'range' => $this->column($countColumn).($startRow + 2).':'.$this->column($countColumn).($startRow + 1 + $count),
            'color' => $barColor,
        ];
    }

    /** @param array<string, mixed> $report
     *  @return list<array{label: string, total: int}>
     */
    private function trendRows(array $report): array
    {
        return array_map(function ($row) use ($report): array {
            $date = CarbonImmutable::parse($row['date'], AdminIncidentReportService::TIMEZONE);

            return [
                'label' => in_array($report['period'], ['quarterly', 'yearly'], true) ? $date->format('Y-m') : $date->format('Y-m-d'),
                'total' => (int) $row['total'],
            ];
        }, $report['byFrequency']);
    }

    private function excelDate(CarbonImmutable $date): float
    {
        $localDate = new DateTimeImmutable($date->format('Y-m-d H:i:s'), new DateTimeZone('UTC'));
        $excelEpoch = new DateTimeImmutable('1899-12-30 00:00:00', new DateTimeZone('UTC'));

        return ($localDate->getTimestamp() - $excelEpoch->getTimestamp()) / 86400;
    }

    private function mergeXml(array $merges): string
    {
        if ($merges === []) {
            return '';
        }

        return '<mergeCells count="'.count($merges).'">'.implode('', array_map(fn ($range) => '<mergeCell ref="'.$range.'"/>', $merges)).'</mergeCells>';
    }

    private function dataBars(array $bars): string
    {
        $xml = '';
        $priority = 1;
        foreach ($bars as $bar) {
            $xml .= '<conditionalFormatting sqref="'.$bar['range'].'"><cfRule type="dataBar" priority="'.$priority++.'"><dataBar><cfvo type="min"/><cfvo type="max"/><color rgb="'.$bar['color'].'"/></dataBar></cfRule></conditionalFormatting>';
        }

        return $xml;
    }

    private function recordConditionalFormatting(int $lastRow): string
    {
        if ($lastRow < 4) {
            return '';
        }

        $rules = [
            ['G4:G'.$lastRow, ['Reported', 'Received', 'Dispatched', 'Completed']],
            ['H4:H'.$lastRow, ['Low', 'Moderate', 'High', 'Critical']],
        ];
        $xml = '';
        $priority = 1;
        foreach ($rules as $ruleIndex => [$range, $labels]) {
            $xml .= '<conditionalFormatting sqref="'.$range.'">';
            foreach ($labels as $labelIndex => $label) {
                $column = $ruleIndex === 0 ? 'G' : 'H';
                $differentialStyle = ($ruleIndex * 4) + $labelIndex;
                $xml .= '<cfRule type="containsText" dxfId="'.$differentialStyle.'" priority="'.$priority++.'" operator="containsText" text="'.$label.'"><formula>NOT(ISERROR(SEARCH(&quot;'.$label.'&quot;,'.$column.'4)))</formula></cfRule>';
            }
            $xml .= '</conditionalFormatting>';
        }

        return $xml;
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="yyyy-mm-dd hh:mm"/></numFmts>'
            .'<fonts count="6"><font><name val="Poppins"/><sz val="10"/><color rgb="FF2B1D1B"/></font><font><name val="Poppins"/><sz val="17"/><b/><color rgb="FFFFFFFF"/></font><font><name val="Poppins"/><sz val="13"/><b/><color rgb="FF5A0006"/></font><font><name val="Poppins"/><sz val="10"/><b/><color rgb="FFFFFFFF"/></font><font><name val="Poppins"/><sz val="10"/><b/><color rgb="FF5A0006"/></font><font><name val="Poppins"/><sz val="15"/><b/><color rgb="FFF37100"/></font></fonts>'
            .'<fills count="7"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF5A0006"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF37100"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFAF5F0"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF6EEE6"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFEDE2D8"/></left><right style="thin"><color rgb="FFEDE2D8"/></right><top style="thin"><color rgb="FFEDE2D8"/></top><bottom style="thin"><color rgb="FFEDE2D8"/></bottom><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="15"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf><xf numFmtId="0" fontId="2" fillId="4" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf><xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf><xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="5" fillId="5" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf><xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="164" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center"/></xf><xf numFmtId="164" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center"/></xf><xf numFmtId="3" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf><xf numFmtId="3" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf></cellXfs>'
            .'<dxfs count="8">'.$this->differentialStyles().'</dxfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    private function differentialStyles(): string
    {
        $colors = [
            ['C81E1E', 'FFFFFF'], ['FFB366', '5A0006'], ['16A34A', 'FFFFFF'], ['4B5563', 'FFFFFF'],
            ['FDC500', '3A2E00'], ['FD8C00', '3A1F00'], ['DC0000', 'FFFFFF'], ['780000', 'FFFFFF'],
        ];

        return implode('', array_map(fn ($colors) => '<dxf><font><b/><color rgb="FF'.$colors[1].'"/></font><fill><patternFill patternType="solid"><fgColor rgb="FF'.$colors[0].'"/><bgColor indexed="64"/></patternFill></fill></dxf>', $colors));
    }

    private function trendUnit(string $period): string
    {
        return in_array($period, ['quarterly', 'yearly'], true) ? 'Month' : 'Day';
    }

    private function column(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $name = chr(65 + (($number - 1) % 26)).$name;
            $number = intdiv($number - 1, 26);
        }

        return $name;
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/><Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/></Types>';
    }

    private function rootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
    }

    private function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Summary" sheetId="1" r:id="rId1"/><sheet name="Incident Records" sheetId="2" r:id="rId2"/></sheets></workbook>';
    }

    private function workbookRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    }

    private function summaryRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/></Relationships>';
    }

    private function logoDrawing(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><xdr:oneCellAnchor><xdr:from><xdr:col>0</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from><xdr:ext cx="1428750" cy="206375"/><xdr:pic><xdr:nvPicPr><xdr:cNvPr id="1" name="ResQLink logo"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr><xdr:blipFill><a:blip r:embed="rId1"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill><xdr:spPr><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:oneCellAnchor></xdr:wsDr>';
    }

    private function logoRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/resqlink-logo-white.png"/></Relationships>';
    }
}
