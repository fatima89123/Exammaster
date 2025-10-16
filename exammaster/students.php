<?php
require 'config.php';
$msg = '';

// handle CSV import
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_csv'])) {
    if (isset($_FILES['csvfile']) && $_FILES['csvfile']['error'] === 0) {
        $tmp = $_FILES['csvfile']['tmp_name'];
        $handle = fopen($tmp, 'r');
        $row = 0;
        $inserted = 0;
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $row++;
            if ($row == 1) continue; // skip header if present
            // Expect: semester_id, roll_no, name, father_name, dob (YYYY-MM-DD)
            $semester_id = (int)($data[0] ?? 0);
            $roll_no = trim($data[1] ?? '');
            $name = trim($data[2] ?? '');
            $father = trim($data[3] ?? '');
            $dob = trim($data[4] ?? null);
            if ($semester_id && $roll_no && $name) {
                $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO students (semester_id, roll_no, name, father_name, dob) VALUES (?,?,?,?,?)");
                mysqli_stmt_bind_param($stmt, "issss", $semester_id, $roll_no, $name, $father, $dob);
                if (mysqli_stmt_execute($stmt)) $inserted++;
                mysqli_stmt_close($stmt);
            }
        }
        fclose($handle);
        $msg = "Import complete. Inserted: $inserted rows.";
    } else {
        $msg = "File upload error.";
    }
}

$semesters = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM semesters"), MYSQLI_ASSOC);
$students = mysqli_fetch_all(mysqli_query($conn, "SELECT s.*, sem.name as semester_name FROM students s JOIN semesters sem ON s.semester_id=sem.id ORDER BY s.semester_id, s.roll_no"), MYSQLI_ASSOC);
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Students - ExamMaster</title></head><body style="font-family:Arial;max-width:900px;margin:20px auto">
  <h2>Students</h2>
  <p><a href="index.php">← Back</a></p>
  <?php if ($msg) echo "<p style='color:green;'>$msg</p>"; ?>

  <h3>Import Students from CSV</h3>
  <form method="post" enctype="multipart/form-data">
    <p>CSV columns: semester_id, roll_no, name, father_name, dob(YYYY-MM-DD). First row can be header.</p>
    <input type="file" name="csvfile" accept=".csv" required>
    <button type="submit" name="import_csv">Upload & Import</button>
  </form>

  <h3>List of students</h3>
  <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%">
    <tr><th>#</th><th>Roll</th><th>Name</th><th>Semester</th><th>Father</th><th>DOB</th></tr>
    <?php foreach($students as $i => $st): ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td><?= htmlspecialchars($st['roll_no']) ?></td>
        <td><?= htmlspecialchars($st['name']) ?></td>
        <td><?= htmlspecialchars($st['semester_name']) ?></td>
        <td><?= htmlspecialchars($st['father_name']) ?></td>
        <td><?= htmlspecialchars($st['dob']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</body></html>
