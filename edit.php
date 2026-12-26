<?php
require "db.php";

$id = $_GET["id"] ?? $_POST["id"] ?? "";
if (!preg_match('/^[a-f0-9]{24}$/i', $id)) {
    die("Invalid student ID.");
}

$filter = ["_id" => new MongoDB\BSON\ObjectId($id)];
$error = "";

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $roll = trim($_POST["roll_no"] ?? "");
        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $course = trim($_POST["course"] ?? "");
        $semester = filter_var($_POST["semester"] ?? "", FILTER_VALIDATE_INT);
        $cgpa = filter_var($_POST["cgpa"] ?? "", FILTER_VALIDATE_FLOAT);

        if ($roll === "" || $name === "") {
            throw new Exception("Roll Number and Name are required.");
        }
        if ($semester === false || $semester < 1 || $semester > 8) {
            throw new Exception("Semester must be between 1 and 8.");
        }
        if ($cgpa === false || $cgpa < 0 || $cgpa > 4) {
            throw new Exception("CGPA must be between 0 and 4.");
        }

        $bulk = new MongoDB\Driver\BulkWrite;
        $bulk->update($filter, ['$set' => [
            "roll_no" => $roll,
            "name" => $name,
            "email" => $email,
            "course" => $course,
            "semester" => $semester,
            "cgpa" => $cgpa
        ]]);
        $manager->executeBulkWrite("university.students", $bulk);
        header("Location: index.php?status=updated");
        exit;
    }

    $query = new MongoDB\Driver\Query($filter);
    $records = $manager->executeQuery("university.students", $query)->toArray();
    if (!$records) {
        die("Student not found.");
    }
    $student = $records[0];
} catch (MongoDB\Driver\Exception\BulkWriteException $ex) {
    $error = "Roll Number already exists. Please use a unique Roll Number.";
} catch (Throwable $ex) {
    $error = $ex->getMessage();
}

if (isset($student) && $_SERVER["REQUEST_METHOD"] === "POST") {
    $student->roll_no = $_POST["roll_no"];
    $student->name = $_POST["name"];
    $student->email = $_POST["email"];
    $student->course = $_POST["course"];
    $student->semester = $_POST["semester"];
    $student->cgpa = $_POST["cgpa"];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit Student</title>
<style>
body{font-family:Arial;background:#eef2f7;padding:30px;color:#263445}
.container{max-width:650px;margin:auto;background:white;padding:28px;border-radius:12px;box-shadow:0 5px 20px #0001}
input{display:block;width:100%;padding:12px;margin:10px 0;border:1px solid #ccd5df;border-radius:6px;box-sizing:border-box}
button,.btn{display:inline-block;background:#234b70;color:white;padding:11px 18px;border:0;border-radius:6px;text-decoration:none;cursor:pointer}
.alert{background:#fdeaea;color:#a11;padding:12px;margin:12px 0;border-radius:6px}
</style>
</head>
<body>
<div class="container">
<h2>Edit Student Record</h2>
<?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
<?php if (isset($student)): ?>
<form method="POST">
<input type="hidden" name="id" value="<?= e($id) ?>">
<label>Roll Number *</label>
<input name="roll_no" value="<?= e($student->roll_no ?? "") ?>" required>
<label>Student Name *</label>
<input name="name" value="<?= e($student->name ?? "") ?>" required>
<label>Email</label>
<input type="email" name="email" value="<?= e($student->email ?? "") ?>">
<label>Course</label>
<input name="course" value="<?= e($student->course ?? "") ?>">
<label>Semester (1–8)</label>
<input type="number" name="semester" min="1" max="8" value="<?= e($student->semester ?? 1) ?>" required>
<label>CGPA (0–4)</label>
<input type="number" name="cgpa" min="0" max="4" step="0.01" value="<?= e($student->cgpa ?? 0) ?>" required>
<button type="submit">Update Student</button>
<a class="btn" href="index.php">Back</a>
</form>
<?php endif; ?>
</div>
</body>
</html>
