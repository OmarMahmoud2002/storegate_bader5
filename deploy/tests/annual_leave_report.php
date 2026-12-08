<?php
define('BASEPATH', __DIR__);
require dirname(__DIR__, 2) . '/vendor/autoload.php';
require dirname(__DIR__, 2) . '/application/libraries/Annual_leave_report.php';
class CI_Model {}
require dirname(__DIR__, 2) . '/application/models/Model_settings.php';
class AnnualSettingsFixture extends Model_settings {
    public $fields = array();
    public function __construct() {}
    public function get_fields($where = array()) { return $this->fields; }
}
function verifyAnnual($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
$report = new Annual_leave_report();
$settings = new AnnualSettingsFixture();
verifyAnnual($settings->annual_leave_days() === 25, 'Missing setting must default to 25.');
foreach (array('0' => 0, '30' => 30, '-1' => 25, '367' => 25, 'invalid' => 25) as $value => $expected) {
    $settings->fields = array('annual_leave_days' => $value);
    verifyAnnual($settings->annual_leave_days() === $expected, 'Invalid annual allowance handling.');
}
$employees = array(array('user_id' => 1, 'user_fillname' => '=Employee', 'job_number' => '001'), array('user_id' => 2, 'user_fillname' => 'B'));
$leave = array('name' => '=Annual', 'leave_type' => 'annual', 'start_date' => '2027-12-31', 'end_date' => '2028-01-03', 'all_employees' => 0, 'employee_ids' => array(1));
$leaves = array($leave, array_merge($leave, array('start_date' => '2028-01-02', 'end_date' => '2028-01-04')),
    array_merge($leave, array('start_date' => '2028-02-29', 'end_date' => '2028-02-29', 'all_employees' => 1)),
    array_merge($leave, array('leave_type' => 'occasion', 'start_date' => '2028-03-01', 'end_date' => '2028-03-10')));
$rows = $report->build(2028, 25, $employees, $leaves, '2028-01-02');
verifyAnnual($rows[0]['total'] === 5 && $rows[0]['taken'] === 2 && $rows[0]['upcoming'] === 3 && $rows[0]['remaining'] === 20, 'Overlaps, year clipping or occasion exclusion failed.');
verifyAnnual($rows[1]['total'] === 1 && $rows[1]['taken'] === 0, 'All employees/leap day failed.');
verifyAnnual($rows[0]['details'][0]['days'] === 3, 'Details not clipped to year.');
verifyAnnual($report->build(2028, 0, $employees, $leaves, '2029-01-01')[0]['remaining'] === -5, 'Zero allowance or exceeded balance failed.');
verifyAnnual($report->build(2028, 30, $employees, array(), '2028-01-01')[1]['remaining'] === 30, 'Dynamic allowance or employees with no leave failed.');
$book = $report->workbook(2028, $rows);
$file = tempnam(sys_get_temp_dir(), 'annual_leave_');
try {
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($file);
    $saved = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
    $sheet = $saved->getSheet(0);
    verifyAnnual($sheet->getCell('A4')->getDataType() === 's' && $sheet->getCell('A4')->getValue() === '=Employee', 'Name interpreted as formula.');
    verifyAnnual($sheet->getCell('B4')->getValue() === '001' && $sheet->getCell('G4')->getValue() === 20, 'Identifier/balance changed during export.');
    verifyAnnual($saved->getSheet(1)->getCell('C4')->getDataType() === 's' && $saved->getSheet(1)->getCell('F4')->getValue() === 3, 'Details export failed.');
    verifyAnnual($sheet->getRightToLeft() && $saved->getSheetCount() === 2, 'Workbook format failed.');
    $saved->disconnectWorksheets();
} finally {
    unlink($file);
    $book->disconnectWorksheets();
}
echo "Annual leave balances, dates and XLSX round-trip passed.\n";
