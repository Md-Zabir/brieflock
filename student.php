<?php
require 'config.php';
$u = require_login('student');

$list = rows('SELECT a.id, a.title, a.due_date, c.code, c.title AS course, c.cover_image, v.version_no, k.acknowledged_at,
    (SELECT COUNT(*) FROM acknowledgements k2 JOIN brief_versions v2 ON v2.id = k2.version_id
      WHERE k2.student_id = ? AND v2.assignment_id = a.id) AS earlier
  FROM assignments a JOIN courses c ON c.id = a.course_id
  JOIN brief_versions v ON v.assignment_id = a.id
    AND v.version_no = (SELECT MAX(version_no) FROM brief_versions WHERE assignment_id = a.id)
  LEFT JOIN acknowledgements k ON k.version_id = v.id AND k.student_id = ?
  ORDER BY a.due_date', [$u['id'], $u['id']]);
$courses = rows('SELECT c.id, c.code, c.title, c.cover_image, COUNT(a.id) AS assignment_count
  FROM courses c LEFT JOIN assignments a ON a.course_id = c.id
  GROUP BY c.id ORDER BY c.code');
$history = rows('SELECT a.id, a.title, v.version_no, k.acknowledged_at FROM acknowledgements k
  JOIN brief_versions v ON v.id = k.version_id JOIN assignments a ON a.id = v.assignment_id
  WHERE k.student_id = ? ORDER BY k.acknowledged_at DESC, k.id DESC', [$u['id']]);

page_start('Student dashboard'); ?>
<section class="welcome-banner">
  <div class="welcome-copy">
    <p class="eyebrow">YOUR STUDENT SPACE</p>
    <h1>Good work starts with a clear brief.</h1>
    <p>Keep every course, deadline, and update in one calm place.</p>
    <div class="welcome-stats">
      <div><strong><?= count($list) ?></strong><span>active briefs</span></div>
      <div><strong><?= count($history) ?></strong><span>acknowledgements</span></div>
    </div>
  </div>
  <img class="welcome-art" src="assets/courses/hero-learning.jpg" alt="">
</section>

<section class="dashboard-section">
  <div class="section-heading">
    <div><p class="eyebrow">THE BIG PICTURE</p><h2>Your courses</h2></div>
    <span class="section-note"><?= count($courses) ?> courses</span>
  </div>
  <div class="course-grid">
    <?php foreach ($courses as $course): ?>
    <article class="course-card">
      <img src="<?= e($course['cover_image']) ?>" alt="" loading="lazy">
      <div class="course-card-copy">
        <span class="course-code"><?= e($course['code']) ?></span>
        <h3><?= e($course['title']) ?></h3>
        <p><?= $course['assignment_count'] ?> <?= $course['assignment_count'] == 1 ? 'brief' : 'briefs' ?></p>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="dashboard-section">
  <div class="section-heading">
    <div><p class="eyebrow">STAY ON TRACK</p><h2>Latest assignments</h2></div>
  </div>
  <?php if (!$list): ?><div class="empty-state">No assignments have been published yet.</div>
  <?php else: ?>
  <div class="assignment-grid">
    <?php foreach ($list as $a): ?>
    <article class="assignment-card">
      <div class="assignment-art">
        <img src="<?= e($a['cover_image']) ?>" alt="" loading="lazy">
        <span><?= e($a['code']) ?></span>
      </div>
      <div class="assignment-card-copy">
        <p class="course-caption"><?= e($a['course']) ?></p>
        <h3><a href="assignment.php?id=<?= $a['id'] ?>"><?= e($a['title']) ?></a></h3>
        <div class="assignment-card-meta">
          <span>Due <?= date('j M Y', strtotime($a['due_date'])) ?></span>
          <span class="stamp">v<?= $a['version_no'] ?></span>
        </div>
        <div class="assignment-card-footer">
          <?php if ($a['acknowledged_at']): ?><span class="status ok">Acknowledged</span>
          <?php elseif ($a['earlier']): ?><span class="status changed">Updated brief</span>
          <?php else: ?><span class="status wait">Needs a read</span><?php endif; ?>
          <a class="text-link" href="assignment.php?id=<?= $a['id'] ?>">View brief <span aria-hidden="true">&rarr;</span></a>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<div class="panel table-responsive">
  <div class="section-heading history-heading">
    <div><p class="eyebrow">YOUR ACTIVITY</p><h2>Acknowledgement history</h2></div>
  </div>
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
