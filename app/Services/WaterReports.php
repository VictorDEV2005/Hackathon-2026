<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class WaterReports
{
    public function __construct(private WaterAnalytics $analytics) {}

    public function create(array $context, string $format): int
    {
        return DB::table('reports')->insertGetId([
            'organization_id' => $context['organization']->id, 'facility_id' => $context['facility'],
            'requested_by' => $context['user']->id, 'report_type' => $context['reportType'], 'format' => $format,
            'period_start' => $context['start']->toDateString(), 'period_end' => $context['start']->addMonth()->toDateString(),
            'snapshot' => json_encode($this->analytics->summary($context), JSON_THROW_ON_ERROR),
        ]);
    }

    public function download(array $context, int $id): StreamedResponse
    {
        $report = DB::table('reports')->where('organization_id', $context['organization']->id)
            ->where('requested_by', $context['user']->id)->where('id', $id)->whereNotNull('snapshot')->first();
        abort_unless($report, 404);
        $snapshot = json_decode($report->snapshot, true, flags: JSON_THROW_ON_ERROR);
        $ids = $snapshot['facility_ids'] ?? [];
        abort_unless(! array_diff($ids, $context['facilities']->keys()->all()), 404);
        $rows = $this->rows($snapshot, $report->report_type);
        $mime = match ($report->format) {
            'csv' => 'text/csv; charset=UTF-8', 'pdf' => 'application/pdf',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        };
        $contents = match ($report->format) {
            'csv' => $this->csv($rows), 'pdf' => $this->pdf($rows), 'xlsx' => $this->excel($rows),
        };

        return response()->streamDownload(static function () use ($contents): void {
            echo $contents;
        }, ($report->report_type === 'environment_summary' ? 'ambiental-' : 'consumo-').$snapshot['period'].'.'.$report->format, ['Content-Type' => $mime, 'Cache-Control' => 'private, no-store']);
    }

    private function rows(array $summary, string $type): array
    {
        if ($type === 'environment_summary') {
            $environment = $summary['environment'];

            return [
                ['Empresa', $summary['company']], ['Instalación', $summary['installation']], ['Periodo', $summary['period']],
                ['Volumen descargado (m³)', $environment['volume']], ['Mediciones dentro del límite (%)', $environment['within']],
                ['Alertas abiertas', $environment['alerts']], ['Incidencias activas', $environment['incidents']],
                ['Instalación del próximo muestreo', 'Fecha'], ...$environment['sampling'],
            ];
        }
        $rows = [
            ['Empresa', $summary['company']], ['Instalación', $summary['installation']], ['Periodo', $summary['period']],
            ['Consumo (m³)', $summary['consumption']], ['Promedio diario (m³)', $summary['average']],
            ['Costo (MXN)', $summary['cost']], ['Variación (%)', $summary['variation']],
            ['Meta (m³)', $summary['target']], ['Avance (%)', $summary['progress']], ['Proyección (m³)', $summary['projection']],
            ['Instalación', 'Consumo (m³)'],
        ];
        foreach ($summary['facilities'] as $facility) {
            $rows[] = [$facility['name'], $facility['consumption']];
        }
        $rows[] = ['Día', 'Consumo (m³)'];
        foreach ($summary['daily'] as $day => $consumption) {
            $rows[] = [$day, $consumption];
        }
        foreach (['weekly' => 'Semana', 'monthly' => 'Mes', 'areas' => 'Área'] as $key => $label) {
            $rows[] = [$label, 'Consumo (m³)'];
            foreach ($summary[$key] ?? [] as $period => $consumption) {
                $rows[] = [$period, $consumption];
            }
        }

        return $rows;
    }

    private function csv(array $rows): string
    {
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            $safe = array_map(static fn ($value) => is_string($value) && preg_match('/^\s*[=+\-@]/u', $value) ? "'".$value : $value, $row);
            fputcsv($stream, $safe, ',', '"', '');
        }
        rewind($stream);
        $contents = stream_get_contents($stream);
        fclose($stream);

        return $contents;
    }

    private function excel(array $rows): string
    {
        abort_unless(class_exists(ZipArchive::class), 503, 'Habilita la extensión zip de PHP para exportar a Excel.');
        $file = tempnam(sys_get_temp_dir(), 'hydromap');
        abort_unless($file, 503);
        try {
            $archive = new ZipArchive;
            abort_unless($archive->open($file, ZipArchive::OVERWRITE) === true, 503);
            $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
            $package = 'http://schemas.openxmlformats.org/package/2006';
            $office = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
            $archive->addFromString('[Content_Types].xml', '<Types xmlns="'.$package.'/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
            $archive->addFromString('_rels/.rels', '<Relationships xmlns="'.$package.'/relationships"><Relationship Id="rId1" Type="'.$office.'/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $archive->addFromString('xl/workbook.xml', '<workbook xmlns="'.$main.'" xmlns:r="'.$office.'"><sheets><sheet name="Consumo" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $archive->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="'.$package.'/relationships"><Relationship Id="rId1" Type="'.$office.'/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
            $sheet = '<worksheet xmlns="'.$main.'"><sheetData>';
            foreach ($rows as $row) {
                $sheet .= '<row>';
                foreach ($row as $value) {
                    $sheet .= is_int($value) || is_float($value)
                        ? '<c><v>'.$value.'</v></c>'
                        : '<c t="inlineStr"><is><t>'.htmlspecialchars((string) $value, ENT_XML1 | ENT_DISALLOWED, 'UTF-8').'</t></is></c>';
                }
                $sheet .= '</row>';
            }
            $archive->addFromString('xl/worksheets/sheet1.xml', $sheet.'</sheetData></worksheet>');
            abort_unless($archive->close(), 503);

            return file_get_contents($file);
        } finally {
            unlink($file);
        }
    }

    private function pdf(array $rows): string
    {
        $objects = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 2 => '', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>'];
        $pages = [];
        foreach (array_chunk($rows, 43) as $page) {
            $commands = "BT /F1 10 Tf 15 TL 45 790 Td\n";
            foreach ($page as $row) {
                $line = str_replace(["\r", "\n"], ' ', implode('  ·  ', $row));
                $text = mb_convert_encoding(mb_strimwidth($line, 0, 95, '…'), 'Windows-1252', 'UTF-8');
                $commands .= '('.addcslashes($text, '\\()').") Tj T*\n";
            }
            $commands .= 'ET';
            $pageId = count($objects) + 1;
            $stream = $pageId + 1;
            $pages[] = $pageId.' 0 R';
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents {$stream} 0 R >>";
            $objects[$stream] = '<< /Length '.strlen($commands).">>\nstream\n".$commands."\nendstream";
        }
        $objects[2] = '<< /Type /Pages /Count '.count($pages).' /Kids ['.implode(' ', $pages).'] >>';
        $document = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $object) {
            $offsets[] = sprintf('%010d 00000 n ', strlen($document));
            $document .= "{$id} 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($document);

        return $document."xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n".implode("\n", $offsets)
            ."\ntrailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
