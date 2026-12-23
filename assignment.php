<?php
require 'config.php';
$u = require_login();
$isLecturer = $u['role'] === 'lecturer';
$id = (int)($_GET['id'] ?? 0);

$a = row('SELECT a.*, c.code, c.title AS course, c.lecturer_id FROM assignments a
          JOIN courses c ON c.id = a.course_id WHERE a.id = ?', [$id]);
if (!$a || ($isLecturer && $a['lecturer_id'] != $u['id'])) { http_response_code(404); exit('Assignment not found.'); }
$latestSql = 'SELECT * FROM brief_versions WHERE assignment_id = ? ORDER BY version_no DESC LIMIT 1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isLecturer) {
        // Publishing only INSERTS: old versions are never changed
        $text = post('instructions');
        $summary = post('change_summary');
        $conn->begin_transaction();
        q('SELECT id FROM assignments WHERE id = ? FOR UPDATE', [$id])->get_result();
        $last = row($latestSql . ' FOR UPDATE', [$id]);
        $same = str_replace("\r", '', $text) === str_replace("\r", '', $last['instructions']);
        if ($text === '' || strlen($text) > 60000 || $summary === '' || strlen($summary) > 500 || $same) {
            flash('Change the instructions and add a short explanation (up to 500 characters).', 'danger');
        } else {
            q('INSERT INTO brief_versions (assignment_id, version_no, instructions, change_summary) VALUES (?, ?, ?, ?)',
              [$id, $last['version_no'] + 1, $text, $summary]);
            flash('New version published.');
        }
        $conn->commit();
    } else {
        $last = row($latestSql, [$id]);
        if (post('version_id') !== (string)$last['id']) {
            flash('The brief changed while you were reading. Read the new version, then acknowledge it.', 'warning');
        } else {
            q('INSERT IGNORE INTO acknowledgements (student_id, version_id) VALUES (?, ?)', [$u['id'], $last['id']]);
            flash('Version ' . $last['version_no'] . ' acknowledged.');
        }
    }
    go("assignment.php?id=$id");
}

$versions = rows('SELECT * FROM brief_versions WHERE assignment_id = ? ORDER BY version_no DESC', [$id]);
$latest = $versions[0];
$view = $latest;
foreach ($versions as $v) if ($v['version_no'] == ($_GET['v'] ?? '')) $view = $v;
$isLatest = $view['id'] == $latest['id'];

page_start($a['title']); ?>
<a href="<?= home($u) ?>">Back to dashboard</a>
<h1 class="mt-2"><?= e($a['title']) ?></h1>
<p class="text-secondary"><?= e($a['code'] . ': ' . $a['course']) ?>. Due <?= date('j M Y', strtotime($a['due_date'])) ?>.</p>
<div class="row g-4">
<div class="col-lg-8">
  <?php if (!$isLatest): ?><div class="alert alert-warning">You are reading an old version. <a href="assignment.php?id=<?= $id ?>">Read the latest (v<?= $latest['version_no'] ?>)</a></div><?php endif; ?>
  <div class="panel sheet <?= $isLatest ? '' : 'old' ?>">
    <h2><span class="stamp">v<?= $view['version_no'] ?></span> <?= $isLatest ? 'Latest brief' : 'Old brief' ?></h2>
    <p class="text-secondary">Published <?= when($view['published_at']) ?><br>Change: <?= e($view['change_summary']) ?></p>
    <div class="brief"><?= e($view['instructions']) ?></div>
    <?php if (!$isLecturer && $isLatest):
      $ack = row('SELECT acknowledged_at FROM acknowledgements WHERE student_id = ? AND version_id = ?', [$u['id'], $latest['id']]); ?>
      <hr>
      <?php if ($ack): ?><p class="status ok mb-0">You acknowledged this version on <?= when($ack['acknowledged_at']) ?></p>
      <?php else: ?>
      <form method="post"><?= csrf() ?><input type="hidden" name="version_id" value="<?= $latest['id'] ?>">
        <label class="d-block mb-2"><input type="checkbox" id="readCheck" required> I have read version <?= $latest['version_no'] ?></label>
        <button class="btn btn-primary" id="ackButton">Acknowledge version <?= $latest['version_no'] ?></button>
      </form>
      <?php endif; endif; ?>
  </div>
</div>
<div class="col-lg-4"><div class="panel">
  <h2>Version history</h2>
  <?php foreach ($versions as $v): ?>
    <div class="version <?= $v['id'] == $view['id'] ? 'current' : '' ?>">
      <a href="assignment.php?id=<?= $id ?>&v=<?= $v['version_no'] ?>">Version <?= $v['version_no'] ?></a>
      <small class="d-block text-secondary"><?= when($v['published_at']) ?></small>
      <div><?= e($v['change_summary']) ?></div>
    </div>
  <?php endforeach; ?>
</div></div>
</div>
<?php if ($isLecturer):
  $students = rows("SELECT u.name, u.email, k.acknowledged_at FROM users u
    LEFT JOIN acknowledgements k ON k.student_id = u.id AND k.version_id = ?
    WHERE u.role = 'student' ORDER BY u.name", [$latest['id']]); ?>
<div class="panel table-responsive">
  <h2>Who acknowledged version <?= $latest['version_no'] ?></h2>
  <table class="table mb-0"><tr><th>Student</th><th>Email</th><th>Status</th></tr>
  <?php foreach ($students as $s): ?>
    <tr><td><?= e($s['name']) ?></td><td><?= e($s['email']) ?></td><td>
      <?= $s['acknowledged_at'] ? '<span class="status ok">Acknowledged ' . when($s['acknowledged_at']) . '</span>' : '<span class="status wait">Not yet</span>' ?>
    </td></tr>
  <?php endforeach; ?>
  </table>
</div>
<div class="panel">
  <h2>Publish a new version</h2>
  <form method="post"><?= csrf() ?>
    <label class="form-label">Updated instructions</label>
    <textarea class="form-control mb-3" name="instructions" rows="8" required><?= e($latest['instructions']) ?></textarea>
    <label class="form-label">What changed?</label>
    <input class="form-control mb-3" name="change_summary" maxlength="500" required>
    <button class="btn btn-primary" data-confirm="Publish a new version? Students will need to acknowledge it again.">Publish new version</button>
  </form>
</div>
<?php endif; page_end();
