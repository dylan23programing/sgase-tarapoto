<?php

namespace App\Services\Exportaciones;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExportarBoletaService
{
    private const BASE_COURSE_ROWS = 12;

    private const FIRST_COURSE_ROW = 7;

    private const LAST_BASE_COURSE_ROW = 18;

    public function generar(array $datos): string
    {
        $templatePath = base_path().'/resources/plantillas/boleta_notas.xlsx';
        $spreadsheet = IOFactory::load($templatePath);
        $sheet = $spreadsheet->getSheetByName('Ini');

        $cursos = $datos['cursos'];
        $resultados = $datos['resultados'];
        $n = count($cursos);

        // Clear example data on right side (columns H-L, rows 1-32).
        for ($r = 1; $r <= 32; $r++) {
            for ($c = 8; $c <= 12; $c++) {
                $col = Coordinate::stringFromColumnIndex($c);
                $sheet->setCellValue($col.$r, '');
            }
        }

        // Amplify rows if needed.
        $this->ampliarFilasCursos($sheet, $n);

        // Clear left course area.
        $lastCourseRow = self::FIRST_COURSE_ROW + max($n, self::BASE_COURSE_ROWS) - 1;
        for ($r = self::FIRST_COURSE_ROW; $r <= $lastCourseRow; $r++) {
            foreach (['A', 'B', 'C', 'D', 'E'] as $col) {
                $sheet->setCellValue($col.$r, '');
            }
        }

        // Header left.
        $sheet->setCellValue('A2', 'CICLO '.$datos['ciclo']);
        $programa = trim(explode('(', (string) ($datos['programa'] ?? ''))[0]);
        $sheet->setCellValue('A3', mb_strtoupper($programa, 'UTF-8'));
        $sheet->setCellValue('A4', 'BOLETA DE NOTAS '.$datos['periodo']);
        $sheet->setCellValue('A5', 'APELLIDOS Y NOMBRES: '.$datos['estudiante']);

        // Courses.
        foreach ($resultados as $idx => $res) {
            $row = self::FIRST_COURSE_ROW + $idx;
            $sheet->setCellValue('A'.$row, $idx + 1);
            $sheet->setCellValue('B'.$row, $res['curso'] ?? $cursos[$idx]['nombre']);
            $sheet->setCellValue('C'.$row, $res['nota'] ?? 0);
            $sheet->setCellValue('D'.$row, $res['creditos'] ?? $cursos[$idx]['creditos']);
            $sheet->setCellValue('E'.$row, ($res['nota'] ?? 0) * ($res['creditos'] ?? $cursos[$idx]['creditos']));
        }

        $lastRow = self::FIRST_COURSE_ROW + $n - 1;
        if ($n === 0) {
            $lastRow = self::FIRST_COURSE_ROW;
        }

        $totalRow = max(self::LAST_BASE_COURSE_ROW + 1, self::FIRST_COURSE_ROW + $n);
        $promedioRow = $totalRow + 1;
        $fechaRow = $promedioRow + 2;

        // Totals.
        $sheet->setCellValue('A'.$totalRow, 'TOTAL');
        $sheet->setCellValue('D'.$totalRow, '=SUM(D7:D'.$lastRow.')');
        $sheet->setCellValue('E'.$totalRow, '=SUM(E7:E'.$lastRow.')');

        // Promedio.
        $sheet->setCellValue('C'.$promedioRow, 'PROM. SEM.');
        $sheet->setCellValue('E'.$promedioRow, '=E'.$totalRow.'/D'.$totalRow);
        $sheet->getStyle('E'.$promedioRow)->getNumberFormat()->setFormatCode('0.000');

        // Fecha.
        $now = now('America/Lima');
        $meses = [1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'];
        $sheet->setCellValue('C'.$fechaRow, (string) $now->day);
        $sheet->setCellValue('D'.$fechaRow, $meses[$now->month]);
        $sheet->setCellValue('E'.$fechaRow, $now->year);

        // Print area.
        $sheet->getPageSetup()->setPrintArea('A1:F'.max(32, $lastRow + 4));

        $dir = storage_path('app/private/exportaciones');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $path = $dir.'/boleta_'.uniqid().'.xlsx';
        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save($path);

        return $path;
    }

    private function ampliarFilasCursos(Worksheet $sheet, int $n): void
    {
        if ($n <= self::BASE_COURSE_ROWS) {
            return;
        }

        $extra = $n - self::BASE_COURSE_ROWS;
        $firstNewRow = self::LAST_BASE_COURSE_ROW + 1; // 19, but totals at 19; insert before 19
        // We need insert before row 19 (totals), pushing totals down.
        $sheet->insertNewRowBefore(19, $extra);

        // Copy style from model course row 7 to new rows.
        for ($k = 0; $k < $extra; $k++) {
            $row = 19 + $k; // after insertion, new rows are 19..19+extra-1? Actually inserted rows become 19... and old totals shift down by extra.
            // We need style rows 19..19+extra-1
            for ($c = 1; $c <= 5; $c++) {
                $col = Coordinate::stringFromColumnIndex($c);
                $sheet->duplicateStyle(
                    $sheet->getStyle($col.self::FIRST_COURSE_ROW),
                    $col.$row
                );
            }
            $sheet->getRowDimension($row)->setRowHeight(10.8);
        }
    }
}
