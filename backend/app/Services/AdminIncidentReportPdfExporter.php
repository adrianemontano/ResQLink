<?php

namespace App\Services;

use App\Models\Incident;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class AdminIncidentReportPdfExporter
{
    private const WIDTH = 842;
    private const HEIGHT = 595;
    private const MARGIN = 28;

    public function __construct(
        private readonly AdminIncidentReportExportFormatter $formatter,
        private readonly AdminIncidentReportPdfLogo $logo,
    ) {}

    /** @param array<string, mixed> $report
     *  @param Builder<Incident> $incidents
     */
    public function download(array $report, Builder $incidents): Response
    {
        $generatedAt = $this->formatter->generatedAt();
        $pages = [$this->summaryPage($report, $generatedAt)];
        $recordCount = (clone $incidents)->count();
        if ($recordCount === 0) {
            $pages[] = $this->incidentPage([], $report, $generatedAt);
        } else {
            $incidents->chunkById(20, function ($batch) use (&$pages, $report, $generatedAt): void {
                $pages[] = $this->incidentPage($batch->all(), $report, $generatedAt);
            }, 'incidents.id', 'id');
        }

        $pdf = $this->buildPdf($pages, $this->logo->imageParts(public_path('images/resqlink-logo.png')));

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->formatter->filename($report, 'pdf').'"',
        ]);
    }

    /** @param array<string, mixed> $report */
    private function summaryPage(array $report, CarbonImmutable $generatedAt): string
    {
        $stream = $this->pageHeader($report, $generatedAt);
        $filters = $this->formatter->filters($report);
        $filterText = $filters === [] ? 'None' : implode(' | ', array_map(fn ($filter) => $filter['label'].': '.$filter['value'], $filters));
        $this->rectangle($stream, self::MARGIN, 72, self::WIDTH - 2 * self::MARGIN, 36, [0.98, 0.96, 0.94]);
        $this->text($stream, 'Applied filters', 37, 77, 7, [0.35, 0.30, 0.28], true);
        $this->text($stream, $this->fitText($filterText, 174), 112, 77, 7, [0.17, 0.11, 0.10]);

        $this->drawKpis($stream, $report);
        $this->drawCharts($stream, $report);
        return $stream;
    }

    /** @param array<string, mixed> $report */
    private function pageHeader(array $report, CarbonImmutable $generatedAt): string
    {
        $stream = "1 1 1 rg 0 0 ".self::WIDTH.' '.self::HEIGHT." re f\n";
        $this->drawLogo($stream, self::MARGIN, 19, 128, 18);
        $this->text($stream, 'ResQLink System Report', 171, 18, 15, [0.35, 0.00, 0.02], true);
        $this->text($stream, $this->formatter->reportTitle($report['reportType']), 171, 40, 10, [0.17, 0.11, 0.10], true);
        $range = $report['startDate']->format('Y-m-d').' to '.$report['endDate']->format('Y-m-d').' | Asia/Manila';
        $this->text($stream, 'Reporting period: '.$range, 171, 54, 7.5, [0.42, 0.36, 0.33]);
        $this->text($stream, 'Generated: '.$generatedAt->format('Y-m-d H:i').' Asia/Manila', 615, 54, 7, [0.42, 0.36, 0.33]);

        return $stream;
    }

    /** @param array<string, mixed> $report */
    private function drawKpis(string &$stream, array $report): void
    {
        $metrics = [
            ['Total Incidents', $report['incidentCounts']['total']],
            ['Active Incidents', $report['incidentCounts']['active']],
            ['Received Incidents', $report['incidentCounts']['received']],
            ['Dispatched Incidents', $report['incidentCounts']['dispatched']],
            ['Completed Incidents', $report['incidentCounts']['completed']],
            ['Archived Incidents', $report['incidentCounts']['archived']],
            ['Average Time to Receive', $this->minutes($report['responseMetrics']['avgReceiveMinutes'])],
            ['Average Time to Dispatch', $this->minutes($report['responseMetrics']['avgDispatchMinutes'])],
            ['Average Time to Complete', $this->minutes($report['responseMetrics']['avgCompleteMinutes'])],
        ];
        $gap = 10;
        $width = (self::WIDTH - 2 * self::MARGIN - 2 * $gap) / 3;
        foreach ($metrics as $index => [$label, $value]) {
            $column = $index % 3;
            $row = intdiv($index, 3);
            $x = self::MARGIN + $column * ($width + $gap);
            $top = 115 + $row * 34;
            $this->rectangle($stream, $x, $top, $width, 28, [0.98, 0.96, 0.94]);
            $this->rectangle($stream, $x, $top, 3, 28, [0.95, 0.44, 0.00]);
            $this->text($stream, (string) $label, $x + 9, $top + 6, 7, [0.35, 0.30, 0.28]);
            $this->text($stream, (string) $value, $x + $width - 48, $top + 5, 10, [0.35, 0.00, 0.02], true);
        }
    }

    /** @param array<string, mixed> $report */
    private function drawCharts(string &$stream, array $report): void
    {
        $charts = [
            ['Incident Trends', 'line', $this->trendRows($report)],
            ['Incidents by Category', 'bar', $report['byCategory']],
            ['Incidents by Status', 'donut', $report['byStatus']],
            ['Incidents by Severity', 'severity', $report['bySeverity']],
            ['Incidents by Barangay', 'bar', $report['byBarangay']],
            ['Dispatches by Response Team', 'team', $report['byTeam']],
        ];
        $gap = 10;
        $width = (self::WIDTH - 2 * self::MARGIN - 2 * $gap) / 3;
        foreach ($charts as $index => [$title, $type, $values]) {
            $column = $index % 3;
            $row = intdiv($index, 3);
            $x = self::MARGIN + $column * ($width + $gap);
            $top = 224 + $row * 128;
            $this->rectangle($stream, $x, $top, $width, 119, [1, 1, 1], [0.93, 0.89, 0.85]);
            $this->text($stream, $title, $x + 9, $top + 8, 8.5, [0.35, 0.00, 0.02], true);
            if ($type === 'line') {
                $this->drawTrend($stream, $values, $x, $top, $width);
            } elseif ($type === 'donut') {
                $this->drawDonut($stream, $values, $x, $top, $width);
            } else {
                $this->drawBars($stream, $values, $x, $top, $width, $type);
            }
        }
    }

    private function drawBars(string &$stream, iterable $values, float $x, float $top, float $width, string $type): void
    {
        $rows = $this->series($values);
        if ($rows === []) {
            $this->text($stream, 'No incidents for this report.', $x + 10, $top + 51, 7, [0.42, 0.36, 0.33]);
            return;
        }

        $shown = array_slice($rows, 0, 4);
        $maximum = max(1, ...array_column($shown, 'total'));
        foreach ($shown as $index => $row) {
            $rowTop = $top + 26 + $index * 19;
            $label = $this->fitText($row['label'], 13);
            $this->text($stream, $label, $x + 8, $rowTop, 6.6, [0.35, 0.30, 0.28]);
            $barX = $x + 85;
            $barWidth = max(2, ($width - 128) * $row['total'] / $maximum);
            $color = $this->chartColor($type, $row['label']);
            $this->rectangle($stream, $barX, $rowTop + 2, $barWidth, 8, $color);
            $this->text($stream, (string) $row['total'], $x + $width - 30, $rowTop, 7, [0.17, 0.11, 0.10], true);
        }
        if (count($rows) > 4) {
            $this->text($stream, '+ '.(count($rows) - 4).' more', $x + 8, $top + 105, 6, [0.42, 0.36, 0.33]);
        }
    }

    private function drawDonut(string &$stream, iterable $values, float $x, float $top, float $width): void
    {
        $rows = $this->series($values);
        $total = array_sum(array_column($rows, 'total'));
        if ($total < 1) {
            $this->text($stream, 'No incidents for this report.', $x + 10, $top + 51, 7, [0.42, 0.36, 0.33]);
            return;
        }

        $centerX = $x + 72;
        $centerY = $top + 74;
        $angle = -M_PI / 2;
        foreach ($rows as $row) {
            $nextAngle = $angle + (2 * M_PI * $row['total'] / $total);
            $this->sector($stream, $centerX, $centerY, 30, $angle, $nextAngle, $this->chartColor('status', $row['label']));
            $angle = $nextAngle;
        }
        $this->circle($stream, $centerX, $centerY, 17, [1, 1, 1]);
        $this->text($stream, (string) $total, $centerX - 7, $top + 68, 9, [0.35, 0.00, 0.02], true);

        foreach (array_slice($rows, 0, 5) as $index => $row) {
            $legendTop = $top + 32 + $index * 15;
            $this->rectangle($stream, $x + 132, $legendTop + 2, 7, 7, $this->chartColor('status', $row['label']));
            $percent = round($row['total'] * 100 / $total);
            $this->text($stream, $this->fitText($row['label'], 12).' '.$percent.'%', $x + 143, $legendTop, 6.4, [0.35, 0.30, 0.28]);
        }
    }

    private function drawTrend(string &$stream, array $rows, float $x, float $top, float $width): void
    {
        $values = array_column($rows, 'total');
        if ($values === [] || max($values) === 0) {
            $this->text($stream, 'No incidents for this report.', $x + 10, $top + 51, 7, [0.42, 0.36, 0.33]);
            return;
        }

        $left = $x + 25;
        $right = $x + $width - 15;
        $chartTop = $top + 35;
        $chartBottom = $top + 91;
        $maxValue = max(1, ...$values);
        $this->line($stream, $left, $chartBottom, $right, $chartBottom, [0.93, 0.89, 0.85]);
        $count = count($rows);
        $prior = null;
        foreach ($rows as $index => $row) {
            $pointX = $count === 1 ? ($left + $right) / 2 : $left + (($right - $left) * $index / ($count - 1));
            $pointY = $chartBottom - (($chartBottom - $chartTop) * $row['total'] / $maxValue);
            if ($prior !== null) {
                $this->line($stream, $prior[0], $prior[1], $pointX, $pointY, [0.35, 0.00, 0.02], 1.4);
            }
            $this->circle($stream, $pointX, $pointY, 2.4, [0.95, 0.44, 0.00]);
            $prior = [$pointX, $pointY];
        }
        $this->text($stream, $rows[0]['label'], $left, $top + 98, 5.5, [0.42, 0.36, 0.33]);
        $this->text($stream, $rows[$count - 1]['label'], $right - 28, $top + 98, 5.5, [0.42, 0.36, 0.33]);
    }

    /** @param list<Incident> $incidents
     *  @param array<string, mixed> $report
     */
    private function incidentPage(array $incidents, array $report, CarbonImmutable $generatedAt): string
    {
        $stream = $this->pageHeader($report, $generatedAt);
        $this->text($stream, 'Incident Details', self::MARGIN, 75, 11, [0.35, 0.00, 0.02], true);
        $this->text($stream, 'Rows on this page: '.count($incidents), 690, 77, 7, [0.42, 0.36, 0.33]);
        $widths = [63, 100, 112, 100, 62, 117, 106, 126];
        $headers = ['Incident ID', 'Date Reported', 'Reporter', 'Category', 'Persons', 'Barangay', 'Status', 'Severity'];
        $top = 91;
        $x = self::MARGIN;
        foreach ($headers as $index => $header) {
            $this->rectangle($stream, $x, $top, $widths[$index], 24, [0.35, 0.00, 0.02]);
            $this->text($stream, $header, $x + 4, $top + 7, 6.5, [1, 1, 1], true);
            $x += $widths[$index];
        }

        if ($incidents === []) {
            $this->rectangle($stream, self::MARGIN, $top + 24, array_sum($widths), 30, [0.98, 0.96, 0.94]);
            $this->text($stream, 'No incidents match this reporting period and filter selection.', self::MARGIN + 10, $top + 34, 8, [0.42, 0.36, 0.33]);
            return $stream;
        }

        foreach ($incidents as $rowIndex => $incident) {
            $record = $this->formatter->incidentRecord($incident);
            $values = [
                $record['id'],
                $record['dateReported']?->format('Y-m-d H:i') ?? '—',
                $record['reporter'] ?: '—',
                $record['category'] ?: '—',
                (string) $record['persons'],
                $record['barangay'] ?: '—',
                $record['status'] ?: '—',
                $record['severity'] ?: '—',
            ];
            $rowTop = $top + 24 + $rowIndex * 22;
            $x = self::MARGIN;
            foreach ($values as $index => $value) {
                $background = $rowIndex % 2 === 0 ? [1, 1, 1] : [0.98, 0.96, 0.94];
                $foreground = [0.17, 0.11, 0.10];
                if ($index === 6) {
                    [$background, $foreground] = $this->badgeColor('status', $value);
                } elseif ($index === 7) {
                    [$background, $foreground] = $this->badgeColor('severity', $value);
                }
                $this->rectangle($stream, $x, $rowTop, $widths[$index], 22, $background, [0.93, 0.89, 0.85]);
                $this->text($stream, $this->fitText($value, max(5, (int) floor($widths[$index] / 4.3))), $x + 4, $rowTop + 7, 6.3, $foreground);
                $x += $widths[$index];
            }
        }

        return $stream;
    }

    private function drawLogo(string &$stream, float $x, float $top, float $width, float $height): void
    {
        $pdfY = self::HEIGHT - $top - $height;
        $stream .= 'q '.number_format($width, 2, '.', '').' 0 0 '.number_format($height, 2, '.', '').' '.number_format($x, 2, '.', '').' '.number_format($pdfY, 2, '.', '')." cm /Logo Do Q\n";
    }

    private function rectangle(string &$stream, float $x, float $top, float $width, float $height, array $fill, ?array $stroke = null): void
    {
        $y = self::HEIGHT - $top - $height;
        $stream .= sprintf("%.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f\n", ...[...$fill, $x, $y, $width, $height]);
        if ($stroke !== null) {
            $stream .= sprintf("%.3f %.3f %.3f RG %.2f %.2f %.2f %.2f re S\n", ...[...$stroke, $x, $y, $width, $height]);
        }
    }

    private function text(string &$stream, string $value, float $x, float $top, float $size, array $color, bool $bold = false): void
    {
        $baseline = self::HEIGHT - $top - $size;
        $font = $bold ? 'F2' : 'F1';
        $stream .= sprintf("%.3f %.3f %.3f rg\nBT /%s %.2f Tf %.2f %.2f Td (%s) Tj ET\n", ...[...$color, $font, $size, $x, $baseline, $this->pdfText($value)]);
    }

    private function line(string &$stream, float $x1, float $y1, float $x2, float $y2, array $color, float $width = 1): void
    {
        $stream .= sprintf("%.3f %.3f %.3f RG %.2f w %.2f %.2f m %.2f %.2f l S\n", ...[...$color, $width, $x1, self::HEIGHT - $y1, $x2, self::HEIGHT - $y2]);
    }

    private function circle(string &$stream, float $x, float $y, float $radius, array $color): void
    {
        $points = [];
        for ($step = 0; $step <= 32; $step++) {
            $angle = 2 * M_PI * $step / 32;
            $points[] = [$x + cos($angle) * $radius, $y + sin($angle) * $radius];
        }
        $this->polygon($stream, $points, $color);
    }

    private function sector(string &$stream, float $x, float $y, float $radius, float $start, float $end, array $color): void
    {
        $steps = max(2, (int) ceil(abs($end - $start) * 12));
        $points = [[$x, $y]];
        for ($step = 0; $step <= $steps; $step++) {
            $angle = $start + (($end - $start) * $step / $steps);
            $points[] = [$x + cos($angle) * $radius, $y + sin($angle) * $radius];
        }
        $this->polygon($stream, $points, $color);
    }

    private function polygon(string &$stream, array $points, array $color): void
    {
        if ($points === []) {
            return;
        }
        $stream .= sprintf("%.3f %.3f %.3f rg %.2f %.2f m\n", ...[...$color, $points[0][0], self::HEIGHT - $points[0][1]]);
        foreach (array_slice($points, 1) as [$x, $y]) {
            $stream .= sprintf("%.2f %.2f l\n", $x, self::HEIGHT - $y);
        }
        $stream .= "h f\n";
    }

    private function series(iterable $values): array
    {
        $rows = [];
        foreach ($values as $row) {
            $rows[] = [
                'label' => (string) (is_array($row) ? $row['label'] : $row->label),
                'total' => (int) (is_array($row) ? $row['total'] : $row->total),
            ];
        }

        return $rows;
    }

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

    private function chartColor(string $type, string $label): array
    {
        if ($type === 'status') {
            return match (strtolower($label)) {
                'reported' => [0.78, 0.12, 0.12],
                'received' => [1.00, 0.70, 0.40],
                'dispatched' => [0.09, 0.64, 0.29],
                'completed' => [0.29, 0.33, 0.39],
                default => [0.35, 0.00, 0.02],
            };
        }
        if ($type === 'severity') {
            return match (strtolower($label)) {
                'low' => [0.99, 0.77, 0.00],
                'moderate' => [0.99, 0.55, 0.00],
                'high' => [0.86, 0.00, 0.00],
                'critical' => [0.47, 0.00, 0.00],
                default => [0.35, 0.00, 0.02],
            };
        }

        return $type === 'team' ? [0.95, 0.44, 0.00] : [0.35, 0.00, 0.02];
    }

    private function badgeColor(string $type, string $label): array
    {
        $rgb = $this->chartColor($type, $label);
        $foreground = match (strtolower($label)) {
            'received' => [0.35, 0.00, 0.02],
            'low' => [0.23, 0.18, 0.00],
            'moderate' => [0.23, 0.12, 0.00],
            default => [1, 1, 1],
        };
        return [$rgb, $foreground];
    }

    private function minutes(?int $minutes): string
    {
        return $minutes === null ? 'N/A' : $minutes.' min';
    }

    private function fitText(string $value, int $maxCharacters): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: '';
        if (strlen($ascii) <= $maxCharacters) {
            return $ascii;
        }

        return substr($ascii, 0, max(1, $maxCharacters - 3)).'...';
    }

    private function pdfText(string $value): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: '';

        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $ascii);
    }

    /** @param list<string> $pages
     *  @param array{width: int, height: int, color: string, alpha: string} $logo
     */
    private function buildPdf(array $pages, array $logo): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            5 => $this->imageObject($logo['width'], $logo['height'], 6, $logo['color'], false),
            6 => $this->imageObject($logo['width'], $logo['height'], null, $logo['alpha'], true),
        ];
        $pageReferences = [];
        $nextObject = 7;
        foreach ($pages as $page) {
            $pageId = $nextObject++;
            $streamId = $nextObject++;
            $pageReferences[] = $pageId.' 0 R';
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::WIDTH.' '.self::HEIGHT.'] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> /XObject << /Logo 5 0 R >> >> /Contents '.$streamId.' 0 R >>';
            $objects[$streamId] = '<< /Length '.strlen($page).">>\nstream\n".$page."\nendstream";
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageReferences).'] /Count '.count($pageReferences).' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $size = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        for ($id = 1; $id < $size; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id] ?? 0);
        }

        return $pdf."trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    private function imageObject(int $width, int $height, ?int $alphaId, string $data, bool $grayscale): string
    {
        $colorSpace = $grayscale ? '/DeviceGray' : '/DeviceRGB';
        $mask = $alphaId ? ' /SMask '.$alphaId.' 0 R' : '';
        return '<< /Type /XObject /Subtype /Image /Width '.$width.' /Height '.$height.' /ColorSpace '.$colorSpace.' /BitsPerComponent 8 /Filter /FlateDecode'.$mask.' /Length '.strlen($data).">>\nstream\n".$data."\nendstream";
    }
}
