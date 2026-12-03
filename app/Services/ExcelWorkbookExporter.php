<?php

namespace App\Services;

use App\Models\CourseAssignment;
use App\Models\Grade;
use App\Models\GradeComponent;

class ExcelWorkbookExporter
{
    /**
     * Build a SpreadsheetML (.xls) workbook for a CourseAssignment.
     *
     * @return array{filename: string, xml: string}
     */
    public static function build(CourseAssignment $course, string $fallbackInstructor = ''): array
    {
        $course->loadMissing(['period', 'faculty']);
        $students = $course->students()->get();

        $grades = Grade::with(['quizzes', 'assignments'])
            ->where('faculty_id', $course->faculty_id)
            ->where('subject_code', $course->subject_code)
            ->where('period_id', $course->period_id)
            ->get()
            ->keyBy('student_id');

        $cfg = GradeComponent::forAssignment($course->id);
        $esc = fn ($v) => htmlspecialchars((string)$v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $periodLabel = $course->period ? "{$course->period->school_year} {$course->period->semester}" : '';
        $filename = preg_replace('/[^A-Za-z0-9_-]+/', '_', "{$course->subject_code}_{$periodLabel}_grading_sheet") . '.xls';
        $instructor = $course->faculty?->full_name ?? $fallbackInstructor;

        $rowsXml = '';
        foreach ($students as $idx => $s) {
            $g = $grades->get($s->id);
            $mtQuiz = $g ? GradeCalculator::avgPercentage(
                $g->quizzes->where('term', 'MT')->pluck('score')->all(),
                $g->quizzes->where('term', 'MT')->pluck('total')->all()
            ) : 0;
            $ftQuiz = $g ? GradeCalculator::avgPercentage(
                $g->quizzes->where('term', 'FT')->pluck('score')->all(),
                $g->quizzes->where('term', 'FT')->pluck('total')->all()
            ) : 0;

            $remarkStyle = ($g?->remarks === 'Passed') ? 'PassCell' : (($g?->remarks === 'Failed') ? 'FailCell' : 'Cell');

            $rowsXml .= '<Row>'
                . '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . ($idx + 1) . '</Data></Cell>'
                . '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $esc($s->student_id) . '</Data></Cell>'
                . '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $esc("{$s->last_name}, {$s->first_name}") . '</Data></Cell>'
                . '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $esc("{$s->course} - {$s->year_level}") . '</Data></Cell>'
                . '<Cell ss:StyleID="Num"><Data ss:Type="Number">' . number_format((float)($g->mt_exam ?? 0), 2, '.', '') . '</Data></Cell>'
                . '<Cell ss:StyleID="Num"><Data ss:Type="Number">' . number_format((float)$mtQuiz, 2, '.', '') . '</Data></Cell>'
                . '<Cell ss:StyleID="Num"><Data ss:Type="Number">' . number_format((float)($g->mt_lab_project ?? 0), 2, '.', '') . '</Data></Cell>'
                . '<Cell ss:StyleID="Num"><Data ss:Type="Number">' . number_format((float)($g->mt_assign_att ?? 0), 2, '.', '') . '</Data></Cell>'
                . '<Cell ss:StyleID="BoldNum"><Data ss:Type="Number">' . number_format((float)($g->mt_grade ?? 0), 2, '.', '') . '</Data></Cell>'
                . '<Cell ss:StyleID="Num"><Data ss:Type="Number">' . number_format((float)($g->ft_exam ?? 0), 2, '.', '') . '</Data></Cell>'
                . '<Cell ss:StyleID="Num"><Data ss:Type="Number">' . number_format((float)$ftQuiz, 2, '.', '') . '</Data></Cell>'
                . '<Cell ss:StyleID="Num"><Data ss:Type="Number">' . number_format((float)($g->ft_lab_project ?? 0), 2, '.', '') . '</Data></Cell>'
                . '<Cell ss:StyleID="Num"><Data ss:Type="Number">' . number_format((float)($g->ft_assign_att ?? 0), 2, '.', '') . '</Data></Cell>'
                . '<Cell ss:StyleID="BoldNum"><Data ss:Type="Number">' . number_format((float)($g->ft_grade ?? 0), 2, '.', '') . '</Data></Cell>'
                . '<Cell ss:StyleID="BoldNum"><Data ss:Type="Number">' . number_format((float)($g->final_rating ?? 0), 2, '.', '') . '</Data></Cell>'
                . '<Cell ss:StyleID="BoldNum"><Data ss:Type="Number">' . number_format((float)($g->grade_point ?? 5.00), 2, '.', '') . '</Data></Cell>'
                . '<Cell ss:StyleID="' . $remarkStyle . '"><Data ss:Type="String">' . $esc($g->remarks ?? 'No Record') . '</Data></Cell>'
                . '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $esc(ucfirst($g->status ?? 'empty')) . '</Data></Cell>'
                . '</Row>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<?mso-application progid="Excel.Sheet"?>'
            . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
            . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
            . '<Styles>'
            . '<Style ss:ID="Title"><Font ss:FontName="Poppins" ss:Size="13" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#991B1B" ss:Pattern="Solid"/></Style>'
            . '<Style ss:ID="Sub"><Font ss:FontName="Poppins" ss:Size="10" ss:Color="#7F1D1D"/><Interior ss:Color="#FEE2E2" ss:Pattern="Solid"/></Style>'
            . '<Style ss:ID="Header"><Font ss:FontName="Poppins" ss:Size="10" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#B91C1C" ss:Pattern="Solid"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FCA5A5"/></Borders></Style>'
            . '<Style ss:ID="Cell"><Font ss:FontName="Poppins" ss:Size="10"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/></Borders></Style>'
            . '<Style ss:ID="Num"><Font ss:FontName="Poppins" ss:Size="10"/><NumberFormat ss:Format="0.00"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/></Borders></Style>'
            . '<Style ss:ID="BoldNum"><Font ss:FontName="Poppins" ss:Size="10" ss:Bold="1"/><NumberFormat ss:Format="0.00"/><Interior ss:Color="#FFF5F5" ss:Pattern="Solid"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/></Borders></Style>'
            . '<Style ss:ID="PassCell"><Font ss:FontName="Poppins" ss:Size="10" ss:Bold="1" ss:Color="#065F46"/><Interior ss:Color="#D1FAE5" ss:Pattern="Solid"/></Style>'
            . '<Style ss:ID="FailCell"><Font ss:FontName="Poppins" ss:Size="10" ss:Bold="1" ss:Color="#991B1B"/><Interior ss:Color="#FEE2E2" ss:Pattern="Solid"/></Style>'
            . '</Styles>'
            . '<Worksheet ss:Name="Grading Sheet">'
            . '<Table>'
            . '<Row><Cell ss:MergeAcross="17" ss:StyleID="Title"><Data ss:Type="String">' . $esc("GRADING SHEET: {$course->subject_code} - {$course->subject_title} ({$periodLabel})") . '</Data></Cell></Row>'
            . '<Row><Cell ss:MergeAcross="17" ss:StyleID="Sub"><Data ss:Type="String">' . $esc("Instructor: {$instructor} | Passing Grade: 60% (3.00) | {$cfg['mt_weight']['label']} {$cfg['mt_weight']['weight']}% + {$cfg['ft_weight']['label']} {$cfg['ft_weight']['weight']}%") . '</Data></Cell></Row>'
            . '<Row>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">#</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">Student ID</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">Student Name</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">Course / Year</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $esc("{$cfg['mt_exam']['label']} ({$cfg['mt_exam']['weight']}%)") . '</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $esc("{$cfg['mt_quiz']['label']} ({$cfg['mt_quiz']['weight']}%)") . '</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $esc("{$cfg['mt_lab']['label']} ({$cfg['mt_lab']['weight']}%)") . '</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $esc("{$cfg['mt_assign']['label']} ({$cfg['mt_assign']['weight']}%)") . '</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $esc("{$cfg['mt_weight']['label']} Grade") . '</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $esc("{$cfg['ft_exam']['label']} ({$cfg['ft_exam']['weight']}%)") . '</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $esc("{$cfg['ft_quiz']['label']} ({$cfg['ft_quiz']['weight']}%)") . '</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $esc("{$cfg['ft_lab']['label']} ({$cfg['ft_lab']['weight']}%)") . '</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $esc("{$cfg['ft_assign']['label']} ({$cfg['ft_assign']['weight']}%)") . '</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $esc("{$cfg['ft_weight']['label']} Grade") . '</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">Final Rating</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">GP</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">Remarks</Data></Cell>'
            . '<Cell ss:StyleID="Header"><Data ss:Type="String">Status</Data></Cell>'
            . '</Row>'
            . $rowsXml
            . '</Table></Worksheet></Workbook>';

        return ['filename' => $filename, 'xml' => $xml];
    }
}
