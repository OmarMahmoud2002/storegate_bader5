<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class Leave_calendar_export
{
    private function text($sheet, $cell, $value)
    {
        $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
    }

    private function format($sheet, $last_column, $last_row)
    {
        $sheet->setRightToLeft(true);
        $sheet->setShowGridlines(false);
        $sheet->getStyle('A1:' . $last_column . $last_row)->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A4:' . $last_column . $last_row)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('D7DCE5');
        $sheet->getStyle('A4:' . $last_column . '5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EEF0F6');
        $sheet->getStyle('A4:' . $last_column . '5')->getFont()->setBold(true);
        $sheet->getStyle('A2')->getFont()->setSize(14)->setBold(true);
        $sheet->getRowDimension(2)->setRowHeight(30);
        $sheet->getRowDimension(3)->setRowHeight(24);
        $sheet->getRowDimension(4)->setRowHeight(26);
        $sheet->getRowDimension(5)->setRowHeight(24);
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A3)
            ->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(1, 5)
            ->setPrintArea('A1:' . $last_column . $last_row);
        $sheet->getHeaderFooter()->setOddFooter('&Cصفحة &P من &N');
    }

    public function build($month, $all_months, $employees, $leaves, $limits)
    {
        $calendar = new Leave_calendar();
        $months = $calendar->months($month, $all_months);
        $book = new Spreadsheet();
        $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
        $book->getProperties()->setTitle('إجازات الموظفين ' . ($all_months ? substr($month, 0, 4) : $month));
        $weekday_names = array('أحد', 'إثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة', 'سبت');
        foreach ($months as $index => $display_month) {
            $data = $calendar->build($display_month, $employees, $leaves);
            $sheet = $index === 0 ? $book->getActiveSheet() : $book->createSheet();
            $sheet->setTitle($data['month_label']);
            $last = Coordinate::stringFromColumnIndex($data['day_count'] + 3);
            $last_day = Coordinate::stringFromColumnIndex($data['day_count'] + 2);
            $sheet->mergeCells('A2:' . $last . '2');
            $this->text($sheet, 'A2', 'إجازات الموظفين — ' . $data['month_label']);
            $sheet->mergeCells('A3:' . $last . '3');
            $this->text($sheet, 'A3', 'الموظفون بإجازة: ' . count($data['calendar']) . ' | المسموح: ' . ($limits[$display_month] ?? count($employees)) . ' | ● يوم إجازة | الأخضر: الجمعة والسبت | أسماء الإجازات وفتراتها في ورقة التفاصيل');
            foreach (array('A' => 'اسم الموظف', 'B' => 'الرقم الوظيفي', $last => 'إجمالي الأيام') as $column => $label) {
                $sheet->mergeCells($column . '4:' . $column . '5');
                $this->text($sheet, $column . '4', $label);
            }
            $sheet->getColumnDimension('A')->setWidth(28);
            $sheet->getColumnDimension('B')->setWidth(16);
            $sheet->getColumnDimension($last)->setWidth(16);
            for ($day = 1; $day <= $data['day_count']; $day++) {
                $column = Coordinate::stringFromColumnIndex($day + 2);
                $weekday = (int) date('w', strtotime(sprintf('%s-%02d', $display_month, $day)));
                $sheet->setCellValue($column . '4', $day);
                $this->text($sheet, $column . '5', $weekday_names[$weekday]);
                $sheet->getColumnDimension($column)->setWidth(7);
                if (in_array($weekday, array(5, 6), true)) {
                    $sheet->getStyle($column . '4:' . $column . max(6, count($data['calendar']) + 5))
                        ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('C4E8CB');
                }
            }
            $row_number = 6;
            foreach ($data['calendar'] as $row) {
                $this->text($sheet, 'A' . $row_number, $row['employee']['user_fillname']);
                $this->text($sheet, 'B' . $row_number, $row['employee']['job_number'] ?? '—');
                $sheet->getRowDimension($row_number)->setRowHeight(30);
                $sheet->getStyle('A' . $row_number)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                foreach ($row['days'] as $day => $day_leaves) {
                    $cell = Coordinate::stringFromColumnIndex($day + 2) . $row_number;
                    $this->text($sheet, $cell, '●');
                    $color = $day_leaves[0]['color'] ?? '#151515';
                    $color = preg_match('/^#[0-9a-fA-F]{6}$/D', $color) ? substr($color, 1) : '151515';
                    $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($color);
                    $brightness = hexdec(substr($color, 0, 2)) * .299 + hexdec(substr($color, 2, 2)) * .587 + hexdec(substr($color, 4, 2)) * .114;
                    $sheet->getStyle($cell)->getFont()->getColor()->setRGB($brightness > 150 ? '182235' : 'FFFFFF');
                }
                $sheet->setCellValue($last . $row_number, '=COUNTIF(C' . $row_number . ':' . $last_day . $row_number . ',"●")');
                $sheet->getStyle($last . $row_number)->getFont()->setBold(true);
                $sheet->getStyle($last . $row_number)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF2C2');
                $row_number++;
            }
            if (!$data['calendar']) {
                $sheet->mergeCells('A6:' . $last . '6');
                $this->text($sheet, 'A6', 'لا توجد إجازات مسجلة خلال هذا الشهر.');
                $sheet->getRowDimension(6)->setRowHeight(30);
            }
            $this->format($sheet, $last, max(6, $row_number - 1));
            for ($day = 1; $day <= $data['day_count']; $day++) {
                $weekday = (int) date('w', strtotime(sprintf('%s-%02d', $display_month, $day)));
                if (in_array($weekday, array(5, 6), true)) {
                    $column = Coordinate::stringFromColumnIndex($day + 2);
                    $sheet->getStyle($column . '4:' . $column . '5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('C4E8CB');
                }
            }
            $sheet->freezePane('C6');
        }

        $details = $book->createSheet();
        $details->setTitle('تفاصيل الإجازات');
        $details->mergeCells('A2:H2');
        $this->text($details, 'A2', 'تفاصيل الإجازات — ' . ($all_months ? substr($month, 0, 4) : $month));
        $details->mergeCells('A3:H3');
        $this->text($details, 'A3', 'الفترات كاملة كما سُجلت. الأيام داخل فترة التقرير لكل إجازة؛ الإجازات المتداخلة لا تُجمع لحساب إجمالي أيام الموظف.');
        $details->mergeCells('A4:H4');
        $this->text($details, 'A4', 'سجل الإجازات');
        $headers = array('اسم الموظف', 'الرقم الوظيفي', 'اسم الإجازة', 'النوع', 'من', 'إلى', 'أيام داخل الفترة', 'اللون');
        foreach ($headers as $index => $label) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $this->text($details, $column . '5', $label);
            $details->getColumnDimension($column)->setWidth(array(28, 16, 36, 14, 16, 16, 20, 14)[$index]);
        }
        $start = $months[0] . '-01';
        $end = date('Y-m-t', strtotime(end($months) . '-01'));
        $row_number = 6;
        foreach ($leaves as $leave) {
            if ($leave['start_date'] > $end || $leave['end_date'] < $start) continue;
            foreach ($employees as $employee) {
                if (!$leave['all_employees'] && !in_array((int) $employee['user_id'], $leave['employee_ids'], true)) continue;
                $days = (new DateTimeImmutable(max($start, $leave['start_date'])))->diff(new DateTimeImmutable(min($end, $leave['end_date'])))->days + 1;
                $values = array($employee['user_fillname'], $employee['job_number'] ?? '—', $leave['name'],
                    ($leave['leave_type'] ?? 'annual') === 'occasion' ? 'مناسبات' : 'سنوية', $leave['start_date'], $leave['end_date']);
                foreach ($values as $index => $value) $this->text($details, Coordinate::stringFromColumnIndex($index + 1) . $row_number, $value);
                $details->setCellValue('G' . $row_number, $days);
                $this->text($details, 'H' . $row_number, $leave['color'] ?? '#151515');
                $details->getStyle('A' . $row_number . ':H' . $row_number)->getAlignment()->setWrapText(true);
                $details->getRowDimension($row_number)->setRowHeight(42);
                $row_number++;
            }
        }
        if ($row_number === 6) {
            $details->mergeCells('A6:H6');
            $this->text($details, 'A6', 'لا توجد إجازات مسجلة خلال هذه الفترة.');
        } else {
            $details->setAutoFilter('A5:H' . ($row_number - 1));
        }
        $this->format($details, 'H', max(6, $row_number - 1));
        $details->freezePane('C6');
        $book->setActiveSheetIndex(0);
        return $book;
    }
}
