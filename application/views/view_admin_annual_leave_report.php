<?php $this->load->view('view_header'); ?>
<?php $this->load->view('view_admin_sidebar'); ?>
<?php
$escape = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
$url = base_url() . MOD_VALUE . 'admin/employees_leaves';
?>
<link rel="stylesheet" href="<?=base_url('public/css/admin-ui-pattern.css')?>">
<link rel="stylesheet" href="<?=base_url('public/css/employees_leaves.css')?>?v=14">
<div class="app-content admin-ui-page leaves-page" dir="rtl">
  <header class="leaves-heading">
    <div><span class="leaves-eyebrow">إجازات الموظفين</span><h1>تقرير الإجازات السنوية</h1><p>الرصيد الحالي لكل موظف: <?=(int)$allowance?> يومًا سنويًا.</p></div>
    <div class="leaves-heading-actions">
      <a class="leaves-secondary" href="<?=$escape($url . '/report?year=' . $year . '&download=1')?>"><i class="bi bi-file-earmark-excel" aria-hidden="true"></i> تحميل Excel</a>
      <a class="leaves-secondary" href="<?=$escape($url)?>">إجازات الموظفين</a>
    </div>
  </header>
  <section class="leaves-panel">
    <form method="get" action="<?=$escape($url . '/report')?>" class="leaves-month-filter">
      <div><label for="report-year">السنة</label><input type="number" id="report-year" name="year" min="2024" max="9999" required value="<?=(int)$year?>"></div>
      <button type="submit" class="leaves-secondary">عرض التقرير</button>
    </form>
    <p class="leaves-hint">الأيام تقويمية وتشمل البداية والنهاية. المناسبات لا تخصم من الرصيد، والتداخل يُحسب مرة واحدة. المستخدم يشمل الإجازات المسجلة حتى اليوم، والمتبقي بعد خصم كل المسجل للسنة بما فيه الحجز لاحقًا. الرصيد يطبق الإعداد الحالي على السنة المختارة؛ العدد السالب يعني تجاوز الرصيد.</p>
    <div style="overflow-x:auto">
      <table class="leaves-management-table">
        <thead><tr><th>الموظف</th><th>الرقم الوظيفي</th><th>الرصيد السنوي</th><th>المستخدم حتى اليوم</th><th>محجوز لاحقًا</th><th>إجمالي المسجل</th><th>المتبقي بعد الحجز</th><th>مواعيد الإجازات</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
          <tr>
            <td><?=$escape($row['employee']['user_fillname'])?></td><td><?=$escape($row['employee']['job_number'] ?? '—')?></td>
            <?php foreach (array('allowance', 'taken', 'upcoming', 'total', 'remaining') as $key): ?><td><?=(int)$row[$key]?></td><?php endforeach; ?>
            <td>
            <?php if ($row['details']): ?>
              <details><summary>عرض الإجازات (<?=count($row['details'])?>)</summary>
              <?php foreach ($row['details'] as $detail): ?><p><?=$escape($detail['name'])?>: <span dir="ltr"><?=$escape($detail['start'])?> — <?=$escape($detail['end'])?></span> (<?=(int)$detail['days']?> يوم داخل السنة)</p><?php endforeach; ?>
              </details>
            <?php else: ?>لا توجد إجازات سنوية<?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="8">لا يوجد موظفون.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
</div>
<script src="<?=base_url('public/js/script.js')?>"></script>
<?php $this->load->view('view_footer'); ?>
