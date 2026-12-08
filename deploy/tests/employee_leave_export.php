<?php
// php deploy/tests/employee_leave_export.php
require __DIR__ . '/employee_leaves.php';
require dirname(__DIR__, 2) . '/vendor/autoload.php';
require dirname(__DIR__, 2) . '/application/libraries/Leave_calendar_export.php';

$calendar = new Leave_calendar();
$exporter = new Leave_calendar_export();
$export_employees = array(
    array('user_id' => 1, 'user_fillname' => '=Employee A', 'job_number' => '00101'),
    array('user_id' => 2, 'user_fillname' => 'Employee B', 'job_number' => '00202'),
);
$export_leaves = array(
    array('id' => 1, 'name' => '=Annual', 'start_date' => '2028-02-28', 'end_date' => '2028-03-02', 'all_employees' => 0, 'employee_ids' => array(1), 'leave_type' => 'annual', 'color' => '#be123c'),
    array('id' => 2, 'name' => 'Occasion', 'start_date' => '2028-02-29', 'end_date' => '2028-02-29', 'all_employees' => 1, 'employee_ids' => array(), 'leave_type' => 'occasion', 'color' => '#aaffbb'),
    array('id' => 3, 'name' => 'Outside year', 'start_date' => '2027-01-01', 'end_date' => '2027-01-01', 'all_employees' => 1, 'employee_ids' => array()),
);
$built = $calendar->build('2028-02', $export_employees, $export_leaves);
checkLeave($built['day_count'] === 29 && count($built['calendar'][0]['days']) === 2, 'Leap year or unique leave days failed.');

foreach (array(false => 2, true => 13) as $all => $expected_sheets) {
    $book = $exporter->build('2028-02', (bool) $all, $export_employees, $export_leaves, array('2028-02' => 0));
    checkLeave($book->getSheetCount() === $expected_sheets, 'Wrong monthly/yearly sheet count.');
    $sheet = $book->getSheetByName('فبراير 2028');
    checkLeave($sheet->getCell('AF6')->getCalculatedValue() === 2, 'Overlapping leave days counted twice.');
    checkLeave($sheet->getCell('AF7')->getCalculatedValue() === 1, 'All-employee leave missing.');
    checkLeave($sheet->getCell('B6')->getValue() === '00101', 'Employment number lost leading zeros.');
    checkLeave($sheet->getCell('A6')->getDataType() === 's', 'Employee name became a formula.');
    checkLeave(strtoupper($sheet->getStyle('AD6')->getFill()->getStartColor()->getRGB()) === 'BE123C', 'Leave color missing.');
    checkLeave($sheet->getRightToLeft() && $sheet->getFreezePane() === 'C6', 'RTL or frozen headings missing.');
    $detail_sheet = $book->getSheetByName('تفاصيل الإجازات');
    checkLeave($detail_sheet->getCell('C6')->getValue() === '=Annual' && $detail_sheet->getCell('C6')->getDataType() === 's', 'Leave name was interpreted as a formula.');
    checkLeave($detail_sheet->getCell('G6')->getValue() === ($all ? 4 : 2), 'Detail days not clipped to export period.');
    checkLeave($detail_sheet->getHighestRow() === 8, 'Details include unrelated records or omit all-employee rows.');
    $file = tempnam(sys_get_temp_dir(), 'leave_export_');
    try {
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($file);
        $saved = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        checkLeave($saved->getSheetCount() === $expected_sheets, 'Saved XLSX lost sheets.');
        checkLeave($saved->getSheetByName('فبراير 2028')->getCell('AF6')->getCalculatedValue() === 2, 'Saved total failed.');
        checkLeave($saved->getSheetByName('فبراير 2028')->getCell('B6')->getValue() === '00101', 'Saved identifier changed.');
        $saved->disconnectWorksheets();
    } finally {
        unlink($file);
        $book->disconnectWorksheets();
    }
}
$data['month'] = '2028-02';
$data['latest_month'] = '2028-12';
$data['all_months'] = true;
$data['leaves'] = $export_leaves;
$data['employees'] = $export_employees;
$data['can_delete'] = false;
$data['capacity_warnings'] = array();
$year_html = $view->render($data);
$year_dom = new DOMDocument();
@$year_dom->loadHTML('<?xml encoding="UTF-8">' . $year_html);
$year_xpath = new DOMXPath($year_dom);
checkLeave($year_xpath->query('//table[@class="leaves-calendar"]')->length === 12, 'Yearly view must show twelve separate month tables.');
checkLeave($year_xpath->query('(//table[@class="leaves-calendar"])[2]//td[@class="leave-total"]')->length === 2, 'Yearly February lost employee rows.');
checkLeave(strpos($year_html, '/export?month=2028-02&amp;all_months=1') !== false, 'Year export link lost selected year.');
expectLeaveDenial($controller, 'employees_leaves.view', 'export');
echo "Monthly/yearly XLSX export, calendar view and permission checks passed.\n";
