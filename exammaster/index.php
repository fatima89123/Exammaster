<?php
require 'config.php';
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>ExamMaster - Dashboard</title>
  <style>
    body{font-family: Arial; max-width:900px;margin:20px auto}
    a{display:inline-block;padding:10px 15px;background:#007bff;color:#fff;text-decoration:none;margin:5px;border-radius:6px}
  </style>
</head>
<body>
  <h1>ExamMaster</h1>
  <p>Simple Examination System (PHP + XAMPP)</p>

  <a href="add_result.php">Add / Update Result</a>
  <a href="view_results.php">View Results</a>
  <a href="students.php">Manage Students / Import CSV</a>
  <a href="export_csv.php">Export Results CSV</a>

  <hr>
  <h3>Quick info</h3>
  <ul>
    <li>Semesters and Students are pre-seeded.</li>
    <li>Use "Add / Update Result" to enter results for a student (marks per subject).</li>
    <li>CSV import/export works with Excel (open CSV in Excel).</li>
  </ul>
</body>
</html>
