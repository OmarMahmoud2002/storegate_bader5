<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Annual_leave_report
{
    public function build($year, $allowance, $employees, $leaves, $today)
    {
        $start = sprintf('%04d-01-01', $year);
        $end = sprintf('%04d-12-31', $year);
        $rows = array();
        foreach ($employees as $employee) {
            $days = array();
            $details = array();
            foreach ($leaves as $leave) {
                if (($leave['leave_type'] ?? 'annual') !== 'annual' || $leave['start_date'] > $end || $leave['end_date'] < $start) continue;
                if (!$leave['all_employees'] && !in_array((int) $employee['user_id'], $leave['employee_ids'], true)) continue;
                $first = new DateTimeImmutable(max($start, $leave['start_date']));
                $last = new DateTimeImmutable(min($end, $leave['end_date']));
                $details[] = array('name' => $leave['name'], 'start' => $leave['start_date'], 'end' => $leave['end_date'], 'days' => $first->diff($last)->days + 1);
                for ($date = $first; $date <= $last; $date = $date->modify('+1 day')) $days[$date->format('Y-m-d')] = true;
            }
            usort($details, function ($a, $b) { return strcmp($a['start'], $b['start']); });
            $taken = count(array_filter(array_keys($days), function ($date) use ($today) { return $date <= $today; }));
            $rows[] = array('employee' => $employee, 'allowance' => (int) $allowance, 'taken' => $taken,
                'upcoming' => count($days) - $taken, 'total' => count($days), 'remaining' => (int) $allowance - count($days), 'details' => $details);
        }
        return $rows;
    }

    public function workbook($year, $rows)
    {
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(11);
        $summary = $book->getActiveSheet()->setTitle('رصيد الإجازات السنوية');
        $details = $book->createSheet()->setTitle('تواريخ الإجازات');
        $summary->fromArray(array('اسم الموظف', 'الرقم الوظيفي', 'الرصيد السنوي', 'المستخدم حتى اليوم', 'محجوز لاحقًا', 'إجمالي المسجل', 'المتبقي بعد الحجز'), null, 'A3');
        $details->fromArray(array('اسم الموظف', 'الرقم الوظيفي', 'اسم الإجازة', 'من', 'إلى', 'أيام داخل السنة'), null, 'A3');
        $write_text = function ($sheet, $cell, $value) {
            $sheet->setCellValueExplicit($cell, (string) $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        };
        $number = 4;
        $detail_number = 4;
        foreach ($rows as $row) {
            $write_text($summary, 'A' . $number, $row['employee']['user_fillname']);
            $write_text($summary, 'B' . $number, $row['employee']['job_number'] ?? '—');
            foreach (array('C' => 'allowance', 'D' => 'taken', 'E' => 'upcoming', 'F' => 'total', 'G' => 'remaining') as $column => $key) $summary->setCellValue($column . $number, $row[$key]);
            foreach ($row['details'] as $detail) {
                $values = array($row['employee']['user_fillname'], $row['employee']['job_number'] ?? '—', $detail['name'], $detail['start'], $detail['end']);
                foreach ($values as $index => $value) $write_text($details, chr(65 + $index) . $detail_number, $value);
                $details->setCellValue('F' . $detail_number, $detail['days']);
                $detail_number++;
            }
            $number++;
        }
        foreach (array(array($summary, 'G', $number), array($details, 'F', $detail_number)) as $item) {
            list($sheet, $last, $next) = $item;
            $sheet->setRightToLeft(true);
            $sheet->mergeCells('A1:' . $last . '1');
            $write_text($sheet, 'A1', 'الإجازات السنوية ' . $year . ' — ' . $sheet->getTitle());
            $sheet->mergeCells('A2:' . $last . '2');
            $write_text($sheet, 'A2', 'أيام تقويمية شاملة البداية والنهاية؛ المناسبات مستبعدة، والتداخل يُحسب مرة واحدة في الملخص. الرصيد هو الإعداد الحالي.');
            $sheet->getStyle('A1:' . $last . '3')->getFont()->setBold(true);
            $sheet->getStyle('A1:' . $last . max(4, $next - 1))->getAlignment()->setWrapText(true);
            $sheet->getRowDimension(2)->setRowHeight(36);
            foreach (range('A', $last) as $column) $sheet->getColumnDimension($column)->setWidth($column === 'A' ? 30 : 23);
            $sheet->freezePane('C4');
            if ($next > 4) $sheet->setAutoFilter('A3:' . $last . ($next - 1));
            else $write_text($sheet, 'A4', 'لا توجد بيانات.');
        }
        $book->setActiveSheetIndex(0);
        return $book;
    }
}
