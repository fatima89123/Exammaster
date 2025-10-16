<?php
require 'config.php';

// export all results
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=results_export.csv');

$output = fopen('php://output', 'w');
// header row
fputcsv($output, ['semester','roll_no','student_name','subject_code','subject_name','marks_obtained','max_marks','total_marks','percentage','grade']);

// fetch all results and marks
$q = "SELECT r.id as result_id, sem.name as semester_name, s.roll_no, s.name as student_name, r.total_marks, r.percentage, r.grade
      FROM results r
      JOIN students s ON r.student_id = s.id
      JOIN semesters sem ON r.semester_id = sem.id
      ORDER BY sem.id, s.roll_no";
$res = mysqli_query($conn, $q);
while ($r = mysqli_fetch_assoc($res)) {
    $rid = $r['result_id'];
    $marks_q = mysqli_prepare($conn, "SELECT sub.code, sub.name, rm.marks_obtained, sub.max_marks FROM result_marks rm JOIN subjects sub ON rm.subject_id = sub.id WHERE rm.result_id = ?");
    mysqli_stmt_bind_param($marks_q, "i", $rid);
    mysqli_stmt_execute($marks_q);
    $mr = mysqli_stmt_get_result($marks_q);
    while ($row = mysqli_fetch_assoc($mr)) {
        fputcsv($output, [
            $r['semester_name'],
            $r['roll_no'],
            $r['student_name'],
            $row['code'],
            $row['name'],
            $row['marks_obtained'],
            $row['max_marks'],
            $r['total_marks'],
            $r['percentage'],
            $r['grade']
        ]);
    }
}
fclose($output);
exit;
