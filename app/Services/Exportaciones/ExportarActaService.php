<?php

namespace App\Services\Exportaciones;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExportarActaService
{
    private const BASE_STUDENT_ROWS = 42;

    private const BASE_COURSE_BLOCKS = 8;

    private const FIRST_STUDENT_ROW = 23;

    private const COURSE_BLOCK_START_COL = 7; // G

    private const MODEL_STUDENT_ROW = 23;

    public function generar(array $datos): string
    {
        $base = base_path();
        $templatePath = $base.'/resources/plantillas/acta_consolidada.xlsx';
        $spreadsheet = IOFactory::load($templatePath);
        $sheet = $spreadsheet->getSheetByName('Consolidado');

        $cursos = $datos['cursos'];
        $estudiantes = $datos['estudiantes'];
        $n = count($cursos);
        $m = count($estudiantes);

        // Amplify columns for extra courses.
        $this->ampliarColumnasCursos($sheet, $n);

        // Amplify rows for extra students.
        $this->ampliarFilasEstudiantes($sheet, $m, $n);

        // Clear example data in student area.
        $lastColIndex = $this->lastColumnIndex($n);
        $lastStudentRow = self::FIRST_STUDENT_ROW + max($m, self::BASE_STUDENT_ROWS) - 1;
        if ($m < self::BASE_STUDENT_ROWS) {
            $lastStudentRow = self::FIRST_STUDENT_ROW + self::BASE_STUDENT_ROWS - 1;
        }
        $this->limpiarAreaEstudiantes($sheet, $lastColIndex, $lastStudentRow);

        // Fill headers.
        $sheet->setCellValue('C10', $datos['programa']);
        $sheet->setCellValue('G10', $datos['periodo']);
        $sheet->setCellValue('C12', $datos['ciclo']);
        $sheet->setCellValue('E12', $datos['seccion']);
        $sheet->setCellValue('G12', $m);

        // Institutional data (optional overrides).
        $inst = $datos['institucion'] ?? [];
        if (! empty($inst['escuela'])) {
            $sheet->setCellValue('C4', $inst['escuela']);
        }
        if (! empty($inst['codigo_modular'])) {
            $sheet->setCellValue('G4', $inst['codigo_modular']);
        }
        if (! empty($inst['rm_licenciamiento'])) {
            $sheet->setCellValue('C6', $inst['rm_licenciamiento']);
        }
        if (! empty($inst['direccion'])) {
            $sheet->setCellValue('G6', $inst['direccion']);
        }
        if (! empty($inst['direccion_general'])) {
            $sheet->setCellValue('C8', $inst['direccion_general']);
        }
        if (! empty($inst['rd_encargatura'])) {
            $sheet->setCellValue('G8', $inst['rd_encargatura']);
        }
        if (! empty($inst['modalidad'])) {
            $sheet->setCellValue('C14', $inst['modalidad']);
        }
        if (! empty($inst['turno'])) {
            $sheet->setCellValue('E14', $inst['turno']);
        }

        // Course blocks.
        for ($i = 0; $i < $n; $i++) {
            $startCol = self::COURSE_BLOCK_START_COL + ($i * 3);
            $startLetter = Coordinate::stringFromColumnIndex($startCol);
            $secondLetter = Coordinate::stringFromColumnIndex($startCol + 1);
            $thirdLetter = Coordinate::stringFromColumnIndex($startCol + 2);

            $sheet->setCellValue($startLetter.'18', $i + 1);
            $sheet->setCellValue($startLetter.'19', $cursos[$i]['nombre']);
            $sheet->setCellValue($startLetter.'20', 'créditos');
            $sheet->setCellValue($startLetter.'21', $cursos[$i]['creditos']);
            $sheet->setCellValue($startLetter.'22', 'C');
            $sheet->setCellValue($secondLetter.'22', 'CS');
            $sheet->setCellValue($thirdLetter.'22', 'Ptj');
        }

        // Clear unused course blocks (up to base).
        for ($i = $n; $i < self::BASE_COURSE_BLOCKS; $i++) {
            $startCol = self::COURSE_BLOCK_START_COL + ($i * 3);
            $startLetter = Coordinate::stringFromColumnIndex($startCol);
            $secondLetter = Coordinate::stringFromColumnIndex($startCol + 1);
            $thirdLetter = Coordinate::stringFromColumnIndex($startCol + 2);
            foreach ([$startLetter, $secondLetter, $thirdLetter] as $col) {
                foreach (range(18, 22) as $r) {
                    $sheet->setCellValue($col.$r, '');
                }
            }
        }

        // Summary column indices.
        $slots = max(self::BASE_COURSE_BLOCKS, $n);
        $summaryStart = self::COURSE_BLOCK_START_COL + ($slots * 3); // puntaje
        $puntajeCol = Coordinate::stringFromColumnIndex($summaryStart);
        $creditosCol = Coordinate::stringFromColumnIndex($summaryStart + 1);
        $promedioCol = Coordinate::stringFromColumnIndex($summaryStart + 2);
        $condicionCol = Coordinate::stringFromColumnIndex($summaryStart + 3);
        $aprobadosStart = $summaryStart + 7;
        $totalAprobadosCol = Coordinate::stringFromColumnIndex($aprobadosStart + $n);
        $porcentajeCol = Coordinate::stringFromColumnIndex($aprobadosStart + $n + 1);

        // Students.
        foreach ($estudiantes as $idx => $est) {
            $row = self::FIRST_STUDENT_ROW + $idx;
            $sheet->setCellValue('A'.$row, $est['numero']);
            $sheet->setCellValueExplicit('B'.$row, (string) $est['dni'], DataType::TYPE_STRING);
            $sheet->getStyle('B'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->setCellValue('C'.$row, mb_strtoupper((string) $est['nombre'], 'UTF-8'));

            foreach ($est['cursos'] as $i => $cd) {
                $startCol = self::COURSE_BLOCK_START_COL + ($i * 3);
                $nivelCol = Coordinate::stringFromColumnIndex($startCol);
                $notaCol = Coordinate::stringFromColumnIndex($startCol + 1);
                $puntajeCursoCol = Coordinate::stringFromColumnIndex($startCol + 2);
                $sheet->setCellValue($nivelCol.$row, $cd['nivel']);
                $sheet->setCellValue($notaCol.$row, $cd['nota']);
                $sheet->setCellValue($puntajeCursoCol.$row, $cd['puntaje']);
            }

            $sheet->setCellValue($puntajeCol.$row, $est['puntaje_semestral']);
            $sheet->setCellValue($creditosCol.$row, $est['creditos_semestre']);
            $sheet->setCellValue($promedioCol.$row, $est['promedio']);
            $sheet->getStyle($promedioCol.$row)->getNumberFormat()->setFormatCode('0.000');
            $sheet->setCellValue($condicionCol.$row, $est['condicion']);

            foreach ($est['cursos'] as $i => $cd) {
                $col = Coordinate::stringFromColumnIndex($aprobadosStart + $i);
                $sheet->setCellValue($col.$row, $cd['aprobado'] ? $cd['creditos'] : 0);
            }
            $sheet->setCellValue($totalAprobadosCol.$row, $est['creditos_aprobados']);
            $sheet->setCellValue($porcentajeCol.$row, round($est['porcentaje'], 1));
            $sheet->getStyle($porcentajeCol.$row)->getNumberFormat()->setFormatCode('0.0');
        }

        // Update print area.
        $lastColLetter = Coordinate::stringFromColumnIndex($lastColIndex);
        $sheet->getPageSetup()->setPrintArea('A1:'.$lastColLetter.$lastStudentRow);

        // Save temp file.
        $dir = storage_path('app/private/exportaciones');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $path = $dir.'/acta_'.uniqid().'.xlsx';
        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save($path);

        return $path;
    }

    private function lastColumnIndex(int $n): int
    {
        $slots = max(self::BASE_COURSE_BLOCKS, $n);

        // Bloques de cursos + puntaje, créditos, promedio y condición + aprobados + total + porcentaje.
        return self::COURSE_BLOCK_START_COL + ($slots * 3) + 8 + $n;
    }

    private function ampliarColumnasCursos(Worksheet $sheet, int $n): void
    {
        if ($n <= self::BASE_COURSE_BLOCKS) {
            return;
        }

        $extra = $n - self::BASE_COURSE_BLOCKS;

        // Insert course block columns before AE (col 31).
        $insertAt = 31; // AE
        $numCols = $extra * 3;
        $sheet->insertNewColumnBefore(Coordinate::stringFromColumnIndex($insertAt), $numCols);

        // After insertion, aprobados start shifted. Insert aprobados columns before AT.
        // Recompute AT index: base 46 + extra*3
        $atIndex = 46 + ($extra * 3);
        $sheet->insertNewColumnBefore(Coordinate::stringFromColumnIndex($atIndex), $extra);

        // Copy styles from model columns to new columns.
        $maxRow = $sheet->getHighestRow();
        // course block model source cols G,H,I (7,8,9)
        $srcCourse = [7, 8, 9];
        for ($k = 0; $k < $extra; $k++) {
            for ($c = 0; $c < 3; $c++) {
                $srcCol = $srcCourse[$c];
                $dstCol = $insertAt + ($k * 3) + $c;
                $srcLetter = Coordinate::stringFromColumnIndex($srcCol);
                $dstLetter = Coordinate::stringFromColumnIndex($dstCol);
                // width
                $w = $sheet->getColumnDimension($srcLetter)->getWidth();
                $sheet->getColumnDimension($dstLetter)->setWidth($w > 0 ? $w : 8.43);
                for ($r = 1; $r <= $maxRow; $r++) {
                    $sheet->duplicateStyle(
                        $sheet->getStyle($srcLetter.$r),
                        $dstLetter.$r
                    );
                }
            }
        }

        // aprobados model source col AL (38) but after first insertion shifted by extra*3
        $srcAprob = 38 + ($extra * 3);
        $srcLetter = Coordinate::stringFromColumnIndex($srcAprob);
        $w = $sheet->getColumnDimension($srcLetter)->getWidth();
        for ($k = 0; $k < $extra; $k++) {
            $dstCol = $atIndex + $k;
            $dstLetter = Coordinate::stringFromColumnIndex($dstCol);
            $sheet->getColumnDimension($dstLetter)->setWidth($w > 0 ? $w : 8.43);
            for ($r = 1; $r <= $maxRow; $r++) {
                $sheet->duplicateStyle(
                    $sheet->getStyle($srcLetter.$r),
                    $dstLetter.$r
                );
            }
        }
    }

    private function ampliarFilasEstudiantes(Worksheet $sheet, int $m, int $n): void
    {
        if ($m <= self::BASE_STUDENT_ROWS) {
            return;
        }

        $extra = $m - self::BASE_STUDENT_ROWS;
        $firstNewRow = self::FIRST_STUDENT_ROW + self::BASE_STUDENT_ROWS; // 65
        // Insert rows at firstNewRow (push down existing empty rows)
        $sheet->insertNewRowBefore($firstNewRow, $extra);

        // Solo las columnas utilizadas por el acta; la plantilla formatea hasta XFD.
        $lastColIdx = $this->lastColumnIndex($n);

        // Copy style from model student row 23 to new rows.
        for ($k = 0; $k < $extra; $k++) {
            $row = $firstNewRow + $k;
            $sheet->getRowDimension($row)->setRowHeight(10.8);
            for ($c = 1; $c <= $lastColIdx; $c++) {
                $colLetter = Coordinate::stringFromColumnIndex($c);
                $sheet->duplicateStyle(
                    $sheet->getStyle($colLetter.self::MODEL_STUDENT_ROW),
                    $colLetter.$row
                );
            }
            // merge C:F
            $sheet->mergeCells('C'.$row.':F'.$row);
        }
    }

    private function limpiarAreaEstudiantes(Worksheet $sheet, int $lastColIndex, int $lastStudentRow): void
    {
        for ($r = self::FIRST_STUDENT_ROW; $r <= $lastStudentRow; $r++) {
            for ($c = 1; $c <= $lastColIndex; $c++) {
                $col = Coordinate::stringFromColumnIndex($c);
                $sheet->setCellValue($col.$r, '');
            }
        }
    }
}
