<?php
require 'config.php';

// filter by semester
$sem_id = isset($_GET['semester']) ? (int)$_GET['semester'] : 0;
$semesters = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM semesters"), MYSQLI_ASSOC);

$where = $sem_id ? "WHERE r.semester_id = $sem_id" : "";
$query = "SELECT r.id as result_id, s.roll_no, s.name, r.total_marks, r.percentage, r.grade, sem.name as semester_name
          FROM results r
          JOIN students s ON r.student_id = s.id
          JOIN semesters sem ON r.semester_id = sem.id
          $where
          ORDER BY sem.id, s.roll_no";
$res = mysqli_query($conn, $query);
$results = mysqli_fetch_all($res, MYSQLI_ASSOC);
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>View Results - ExamMaster</title></head>
<body style="font-family:Arial;max-width:900px;margin:20px auto">
  <h2>Results</h2>
  <p><a href="index.php">← Back</a></p>

  <form method="get">
    <label>Select Semester:
      <select name="semester" onchange="this.form.submit()">
        <option value="">All</option>
        <?php foreach($semesters as $s): ?>
          <option value="<?= $s['id'] ?>" <?= $sem_id==$s['id'] ? 'selected':'' ?>><?= htmlspecialchars($s['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </form>

  <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;margin-top:15px;width:100%">
    <tr><th>#</th><th>Roll</th><th>Name</th><th>Semester</th><th>Total</th><th>%</th><th>Grade</th><th>Action</th></tr>
    <?php foreach($results as $i => $r): ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td><?= htmlspecialchars($r['roll_no']) ?></td>
        <td><?= htmlspecialchars($r['name']) ?></td>
        <td><?= htmlspecialchars($r['semester_name']) ?></td>
        <td><?= htmlspecialchars($r['total_marks']) ?></td>
        <td><?= htmlspecialchars($r['percentage']) ?></td>
        <td><?= htmlspecialchars($r['grade']) ?></td>
        <td><a href="result_detail.php?id=<?= $r['result_id'] ?>">View</a></td>
      </tr>
    <?php endforeach; ?>
  </table>
</body>
</html>
