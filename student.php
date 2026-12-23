<?php
require 'config.php';
$u = require_login('student');

$list = rows('SELECT a.id, a.title, a.due_date, c.code, v.version_no, k.acknowledged_at,
    (SELECT COUNT(*) FROM acknowledgements k2 JOIN brief_versions v2 ON v2.id = k2.version_id
      WHERE k2.student_id = ? AND v2.assignment_id = a.id) AS earlier
  FROM assignments a JOIN courses c ON c.id = a.course_id
  JOIN brief_versions v ON v.assignment_id = a.id
    AND v.version_no = (SELECT MAX(version_no) FROM brief_versions WHERE assignment_id = a.id)
  LEFT JOIN acknowledgements k ON k.version_id = v.id AND k.student_id = ?
  ORDER BY a.due_date', [$u['id'], $u['id']]);
$history = rows('SELECT a.id, a.title, v.version_no, k.acknowledged_at FROM acknowledgements k
  JOIN brief_versions v ON v.id = k.version_id JOIN assignments a ON a.id = v.assignment_id
  WHERE k.student_id = ? ORDER BY k.acknowledged_at DESC, k.id DESC', [$u['id']]);

page_start('Student dashboard'); ?>
<h1>Assignments</h1>
<div class="panel table-responsive">
<?php if (!$list): ?><p class="mb-0">No assignments have been published yet.</p>
<?php else: ?>
<table class="table align-middle mb-0">
  <tr><th>Course</th><th>Assignment</th><th>Due</th><th>Latest</th><th>Your status</th></tr>
  <?php foreach ($list as $a): ?>
  <tr><td><?= e($a['code']) ?></td>
    <td><a href="assignment.php?id=<?= $a['id'] ?>"><?= e($a['title']) ?></a></td>
    <td><?= date('j M Y', strtotime($a['due_date'])) ?></td>
    <td><span class="stamp">v<?= $a['version_no'] ?></span></td>
    <td><?php if ($a['acknowledged_at']): ?><span class="status ok">Acknowledged</span>
      <?php elseif ($a['earlier']): ?><span class="status changed">Changed, acknowledge again</span>
      <?php else: ?><span class="status wait">Not acknowledged</span><?php endif; ?></td></tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<div class="panel table-responsive">
  <h2>Your acknowledgement history</h2>
<?php if (!$history): ?><p class="mb-0">Nothing yet. Open an assignment to read and acknowledge it.</p>
<?php else: ?>
  <table class="table mb-0"><tr><th>Assignment</th><th>Version</th><th>Acknowledged</th></tr>
  <?php foreach ($history as $h): ?>
    <tr><td><?= e($h['title']) ?></td>
    <td><a href="assignment.php?id=<?= $h['id'] ?>&v=<?= $h['version_no'] ?>">v<?= $h['version_no'] ?></a></td>
    <td><?= when($h['acknowledged_at']) ?></td></tr>
  <?php endforeach; ?>
  </table>
<?php endif; ?>
</div>
<?php page_end();
