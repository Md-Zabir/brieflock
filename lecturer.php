<?php
require 'config.php';
$u = require_login('lecturer');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'course') {
        $code = strtoupper(post('code'));
        $title = post('title');
        if ($code === '' || $title === '' || strlen($code) > 20 || strlen($title) > 150) {
            flash('Enter a course code and title.', 'danger');
        } elseif (row('SELECT id FROM courses WHERE code = ?', [$code])) {
            flash('That course code already exists.', 'danger');
        } else {
            q('INSERT INTO courses (lecturer_id, code, title) VALUES (?, ?, ?)', [$u['id'], $code, $title]);
            flash('Course created.');
        }
    } elseif (post('action') === 'assignment') {
        $course = row('SELECT id FROM courses WHERE id = ? AND lecturer_id = ?', [post('course_id'), $u['id']]);
        $title = post('title');
        $text = post('instructions');
        $due = DateTime::createFromFormat('Y-m-d', post('due_date'));
        if (!$course || $title === '' || strlen($title) > 150 || $text === '' || strlen($text) > 60000
            || !$due || $due->format('Y-m-d') !== post('due_date')) {
            flash('Fill in every field with a valid value.', 'danger');
        } else {
            // Assignment and its version 1 are saved together
            $conn->begin_transaction();
            q('INSERT INTO assignments (course_id, title, due_date) VALUES (?, ?, ?)', [$course['id'], $title, post('due_date')]);
            $id = $conn->insert_id;
            q("INSERT INTO brief_versions (assignment_id, version_no, instructions, change_summary) VALUES (?, 1, ?, 'First publication')", [$id, $text]);
            $conn->commit();
            flash('Assignment published as version 1.');
            go("assignment.php?id=$id");
        }
    }
    go('lecturer.php');
}

$courses = rows('SELECT c.id, c.code, c.title, c.cover_image, COUNT(a.id) AS assignment_count
  FROM courses c LEFT JOIN assignments a ON a.course_id = c.id
  WHERE c.lecturer_id = ? GROUP BY c.id ORDER BY c.code', [$u['id']]);
$list = rows('SELECT a.id, a.title, a.due_date, c.code, v.version_no,
    (SELECT COUNT(*) FROM acknowledgements k WHERE k.version_id = v.id) AS acked
  FROM assignments a JOIN courses c ON c.id = a.course_id
  JOIN brief_versions v ON v.assignment_id = a.id
    AND v.version_no = (SELECT MAX(version_no) FROM brief_versions WHERE assignment_id = a.id)
  WHERE c.lecturer_id = ? ORDER BY a.id DESC', [$u['id']]);
$students = row("SELECT COUNT(*) AS n FROM users WHERE role = 'student'")['n'];

page_start('Lecturer dashboard'); ?>
<section class="welcome-banner lecturer-banner">
  <div class="welcome-copy">
    <p class="eyebrow">LECTURER WORKSPACE</p>
    <h1>Every brief, beautifully in sync.</h1>
    <p>Publish updates once. Give every student the same clear starting point.</p>
    <div class="welcome-stats">
      <div><strong><?= count($courses) ?></strong><span>courses</span></div>
      <div><strong><?= count($list) ?></strong><span>active briefs</span></div>
      <div><strong><?= $students ?></strong><span>students</span></div>
    </div>
  </div>
  <img class="welcome-art" src="assets/courses/hero-learning.jpg" alt="">
</section>

<section class="dashboard-section">
  <div class="section-heading">
    <div><p class="eyebrow">YOUR TEACHING SPACE</p><h2>Course collection</h2></div>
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
    <div><p class="eyebrow">PUBLISHED WORK</p><h2>Your assignments</h2></div>
  </div>
<div class="panel table-responsive">
<?php if (!$list): ?><p class="mb-0">No assignments yet. Create a course, then publish an assignment below.</p>
<?php else: ?>
<table class="table align-middle mb-0">
  <tr><th>Course</th><th>Assignment</th><th>Due</th><th>Latest</th><th>Acknowledged</th></tr>
  <?php foreach ($list as $a): ?>
  <tr><td><?= e($a['code']) ?></td>
    <td><a href="assignment.php?id=<?= $a['id'] ?>"><?= e($a['title']) ?></a></td>
    <td><?= date('j M Y', strtotime($a['due_date'])) ?></td>
    <td><span class="stamp">v<?= $a['version_no'] ?></span></td>
    <td><?= $a['acked'] ?> of <?= $students ?> students</td></tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
</section>

<div class="row g-4">
  <div class="col-lg-4"><div class="panel">
    <h2>New course</h2>
    <form method="post"><?= csrf() ?><input type="hidden" name="action" value="course">
      <label class="form-label">Course code</label><input class="form-control mb-3" name="code" maxlength="20" required>
      <label class="form-label">Course title</label><input class="form-control mb-3" name="title" maxlength="150" required>
      <button class="btn btn-primary">Create course</button>
    </form>
  </div></div>
  <div class="col-lg-8"><div class="panel">
    <h2>New assignment</h2>
    <form method="post"><?= csrf() ?><input type="hidden" name="action" value="assignment">
      <label class="form-label">Course</label>
      <select class="form-select mb-3" name="course_id" required>
        <option value="">Choose a course</option>
        <?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['code'] . ': ' . $c['title']) ?></option><?php endforeach; ?>
      </select>
      <label class="form-label">Assignment title</label><input class="form-control mb-3" name="title" maxlength="150" required>
      <label class="form-label">Due date</label><input class="form-control mb-3" type="date" name="due_date" required>
      <label class="form-label">Instructions</label><textarea class="form-control mb-3" name="instructions" rows="6" required></textarea>
      <button class="btn btn-primary" data-confirm="Publish this assignment? Published versions cannot be edited.">Publish assignment</button>
    </form>
  </div></div>
</div>
<?php page_end();
