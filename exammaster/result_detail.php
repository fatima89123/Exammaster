<?php
require 'config.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { header('Location: view_results.php'); exit; }

$q = mysqli_prepare($conn, "SELECT r.id, r.total_marks, r.percentage, r.grade, s.roll_no, s.name, sem.name as semester_name
                           FROM results r
                           JOIN students s ON r.student_id = s.id
                           JOIN semesters sem ON r.semester_id = sem.id
                           WHERE r.id = ?");
mysqli_stmt_bind_param($q, "i", $id);
mysqli_stmt_execute($q);
$res = mysqli_stmt_get_result($q);
$row = mysqli_fetch_assoc($res);
if (!$row) { echo "Result not found."; exit; }

$marks_q = mysqli_prepare($conn, "SELECT sub.code, sub.name, rm.marks_obtained, sub.max_marks
                                  FROM result_marks rm
                                  JOIN subjects sub ON rm.subject_id = sub.id
                                  WHERE rm.result_id = ?");
mysqli_stmt_bind_param($marks_q, "i", $id);
mysqli_stmt_execute($marks_q);
$marks_res = mysqli_stmt_get_result($marks_q);
$marks = mysqli_fetch_all($marks_res, MYSQLI_ASSOC);
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Result Detail</title></head><body style="font-family:Arial;max-width:800px;margin:20px auto">
  <h2>Result Detail</h2>
  <p><a href="view_results.php">← Back</a></p>
  <p><strong><?= htmlspecialchars($row['roll_no'] . ' - ' . $row['name']) ?></strong><br>
     Semester: <?= htmlspecialchars($row['semester_name']) ?><br>
     Total: <?= $row['total_marks'] ?>, Percentage: <?= $row['percentage'] ?>%, Grade: <?= $row['grade'] ?>
  </p>

  <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;">
    <tr><th>Code</th><th>Subject</th><th>Marks Obtained</th><th>Max</th></tr>
    <?php foreach($marks as $m): ?>
      <tr>
        <td><?= htmlspecialchars($m['code']) ?></td>
        <td><?= htmlspecialchars($m['name']) ?></td>
        <td><?= htmlspecialchars($m['marks_obtained']) ?></td>
        <td><?= htmlspecialchars($m['max_marks']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</body></html>
