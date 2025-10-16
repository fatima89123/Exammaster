<?php
require 'config.php';

// Helper: grade calculator
function calc_grade($percentage) {
    if ($percentage >= 80) return 'A+';
    if ($percentage >= 70) return 'A';
    if ($percentage >= 60) return 'B';
    if ($percentage >= 50) return 'C';
    if ($percentage >= 40) return 'D';
    return 'F';
}

// handle POST (save)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_result'])) {
    $student_id = (int)$_POST['student_id'];
    $semester_id = (int)$_POST['semester_id'];

    // Collect marks: subject_id => marks
    $marks = $_POST['marks']; // array subject_id => marks

    // compute totals
    $total = 0; $max_total = 0;
    foreach ($marks as $sub_id => $m) {
        $m_val = (int)$m;
        // get max_marks for subject
        $q = mysqli_query($conn, "SELECT max_marks FROM subjects WHERE id = " . (int)$sub_id);
        $row = mysqli_fetch_assoc($q);
        $max = $row ? (int)$row['max_marks'] : 100;
        $total += $m_val;
        $max_total += $max;
    }
    $percentage = $max_total ? round(($total / $max_total)*100,2) : 0;
    $grade = calc_grade($percentage);

    // If result exists for student & semester, update; else insert
    $stmt = mysqli_prepare($conn, "SELECT id FROM results WHERE student_id = ? AND semester_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $student_id, $semester_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $existing_result_id);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    if ($existing_result_id) {
        // update results table
        $upd = mysqli_prepare($conn, "UPDATE results SET total_marks=?, percentage=?, grade=?, created_at=NOW() WHERE id=?");
        mysqli_stmt_bind_param($upd, "ddsi", $total, $percentage, $grade, $existing_result_id);
        mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);

        // delete old marks and insert new
        mysqli_query($conn, "DELETE FROM result_marks WHERE result_id = " . (int)$existing_result_id);
        $result_id = $existing_result_id;
    } else {
        $ins = mysqli_prepare($conn, "INSERT INTO results (student_id, semester_id, total_marks, percentage, grade) VALUES (?,?,?,?,?)");
        mysqli_stmt_bind_param($ins, "iiids", $student_id, $semester_id, $total, $percentage, $grade);
        mysqli_stmt_execute($ins);
        $result_id = mysqli_insert_id($conn);
        mysqli_stmt_close($ins);
    }

    // insert result_marks
    $stmt_ins = mysqli_prepare($conn, "INSERT INTO result_marks (result_id, subject_id, marks_obtained) VALUES (?,?,?)");
    foreach ($marks as $sub_id => $m) {
        $m_val = (int)$m;
        mysqli_stmt_bind_param($stmt_ins, "iii", $result_id, $sub_id, $m_val);
        mysqli_stmt_execute($stmt_ins);
    }
    mysqli_stmt_close($stmt_ins);

    $msg = "Result saved. Total: $total | Percentage: $percentage% | Grade: $grade";
}

// fetch semesters
$sem_q = mysqli_query($conn, "SELECT * FROM semesters");
$semesters = mysqli_fetch_all($sem_q, MYSQLI_ASSOC);

// if semester selected via GET, fetch students & subjects
$selected_sem = isset($_GET['semester_id']) ? (int)$_GET['semester_id'] : 0;
$selected_student = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

$students = [];
$subjects = [];
if ($selected_sem) {
    $sqq = mysqli_prepare($conn, "SELECT id, roll_no, name FROM students WHERE semester_id = ? ORDER BY roll_no");
    mysqli_stmt_bind_param($sqq, "i", $selected_sem);
    mysqli_stmt_execute($sqq);
    $res = mysqli_stmt_get_result($sqq);
    $students = mysqli_fetch_all($res, MYSQLI_ASSOC);

    $subq = mysqli_prepare($conn, "SELECT id, code, name, max_marks FROM subjects WHERE semester_id = ? ORDER BY id");
    mysqli_stmt_bind_param($subq, "i", $selected_sem);
    mysqli_stmt_execute($subq);
    $sres = mysqli_stmt_get_result($subq);
    $subjects = mysqli_fetch_all($sres, MYSQLI_ASSOC);
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Add / Update Result - ExamMaster</title>
  <style>body{font-family:Arial;width:900px;margin:20px auto} label{display:block;margin-top:8px}</style>
</head>
<body>
  <h2>Add / Update Result</h2>
  <p><a href="index.php">← Back</a></p>

  <?php if (!empty($msg)) echo "<p style='color:green;'>$msg</p>"; ?>

  <form method="get">
    <label>
      Select Semester:
      <select name="semester_id" onchange="this.form.submit()">
        <option value="">-- Select --</option>
        <?php foreach($semesters as $s): ?>
          <option value="<?= $s['id'] ?>" <?= $selected_sem==$s['id'] ? 'selected':'' ?>><?= htmlspecialchars($s['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </form>

  <?php if ($selected_sem): ?>
    <form method="get">
      <input type="hidden" name="semester_id" value="<?= $selected_sem ?>">
      <label>
        Select Student:
        <select name="student_id" onchange="this.form.submit()">
          <option value="">-- Select student --</option>
          <?php foreach($students as $st): ?>
            <option value="<?= $st['id'] ?>" <?= $selected_student==$st['id'] ? 'selected':'' ?>><?= htmlspecialchars($st['roll_no'] . ' - ' . $st['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </form>
  <?php endif; ?>

  <?php if ($selected_sem && $selected_student && !empty($subjects)): ?>
    <?php
      // If existing result, load marks
      $existing_marks = [];
      $q = mysqli_prepare($conn, "SELECT r.id, rm.subject_id, rm.marks_obtained FROM results r JOIN result_marks rm ON r.id=rm.result_id WHERE r.student_id=? AND r.semester_id=?");
      mysqli_stmt_bind_param($q, "ii", $selected_student, $selected_sem);
      mysqli_stmt_execute($q);
      $resq = mysqli_stmt_get_result($q);
      while($row = mysqli_fetch_assoc($resq)) {
        $existing_marks[$row['subject_id']] = $row['marks_obtained'];
      }
    ?>
    <form method="post">
      <input type="hidden" name="student_id" value="<?= $selected_student ?>">
      <input type="hidden" name="semester_id" value="<?= $selected_sem ?>">

      <h3>Enter marks for subjects</h3>
      <?php foreach($subjects as $sub): ?>
        <label>
          <?= htmlspecialchars($sub['code'] . ' - ' . $sub['name']) ?> (Max: <?= $sub['max_marks'] ?>):
          <input type="number" name="marks[<?= $sub['id'] ?>]" min="0" max="<?= $sub['max_marks'] ?>" value="<?= isset($existing_marks[$sub['id']]) ? $existing_marks[$sub['id']] : '' ?>" required>
        </label>
      <?php endforeach; ?>

      <button type="submit" name="save_result">Save Result</button>
    </form>
  <?php endif; ?>

</body>
</html>
