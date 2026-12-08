<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Leave_calendar
{
    public function month_names()
    {
        return array(1 => 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر');
    }

    public function months($month, $all_months = false)
    {
        if (!$all_months) return array($month);
        $months = array();
        for ($number = 1; $number <= 12; $number++) $months[] = substr($month, 0, 4) . sprintf('-%02d', $number);
        return $months;
    }

    public function build($month, $employees, $leaves)
    {
        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));
        $leaves = array_values(array_filter($leaves, function ($leave) use ($start, $end) {
            return $leave['start_date'] <= $end && $leave['end_date'] >= $start;
        }));
        $calendar = array();
        foreach ($employees as $employee) {
            $days = array();
            foreach ($leaves as $leave) {
                if (!$leave['all_employees'] && !in_array((int) $employee['user_id'], $leave['employee_ids'], true)) continue;
                $first = max($start, $leave['start_date']);
                $last = min($end, $leave['end_date']);
                for ($day = (int) substr($first, 8, 2); $day <= (int) substr($last, 8, 2); $day++) $days[$day][] = $leave;
            }
            if ($days) $calendar[] = array('employee' => $employee, 'days' => $days);
        }
        $names = $this->month_names();
        return array('calendar' => $calendar, 'leaves' => $leaves, 'day_count' => (int) substr($end, 8, 2),
            'month_label' => $names[(int) substr($month, 5, 2)] . ' ' . substr($month, 0, 4));
    }
}
