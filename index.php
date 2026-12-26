<?php
require "db.php";
$message = "";
$error = "";
$search = trim($_GET["search"] ?? "");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $action = $_POST["action"] ?? "";

        if ($action === "add") {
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
            $bulk->insert([
                "roll_no" => $roll,
                "name" => $name,
                "email" => $email,
                "course" => $course,
                "semester" => $semester,
                "cgpa" => $cgpa
            ]);
            $manager->executeBulkWrite("university.students", $bulk);
            header("Location: index.php?status=added");
            exit;
        }

        if ($action === "delete") {
            $id = $_POST["id"] ?? "";
            if (!preg_match('/^[a-f0-9]{24}$/i', $id)) {
                throw new Exception("Invalid student ID.");
            }
            $bulk = new MongoDB\Driver\BulkWrite;
            $bulk->delete(["_id" => new MongoDB\BSON\ObjectId($id)], ["limit" => 1]);
            $result = $manager->executeBulkWrite("university.students", $bulk);
            header("Location: index.php?status=" . ($result->getDeletedCount() ? "deleted" : "notfound"));
            exit;
        }
    } catch (MongoDB\Driver\Exception\BulkWriteException $ex) {
        $error = "Roll Number already exists or database rejected this record.";
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

if (isset($_GET["status"])) {
    $messages = [
        "added" => "Student added successfully!",
        "updated" => "Student updated successfully!",
        "deleted" => "Student deleted successfully!",
        "notfound" => "Student record was not found."
    ];
    $message = $messages[$_GET["status"]] ?? "";
}

try {
    $filter = [];
    if ($search !== "") {
        $filter["name"] = new MongoDB\BSON\Regex(preg_quote($search), "i");
    }
    $query = new MongoDB\Driver\Query($filter, ["sort" => ["name" => 1]]);
    $students = $manager->executeQuery("university.students", $query)->toArray();
} catch (Throwable $ex) {
    $students = [];
    $error = "Unable to load students: " . $ex->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Student Records Management</title>
<style>
*{box-sizing:border-box}
body{margin:0;padding:30px;background:#eef2f7;font-family:Arial,sans-serif;color:#263445}
.container{max-width:1100px;margin:auto;background:white;padding:28px;border-radius:12px;box-shadow:0 5px 20px #0001}
h1{color:#183b60;margin-top:0}
h2{font-size:20px;color:#234b70}
form{margin:15px 0}
input{padding:11px;border:1px solid #ccd5df;border-radius:6px;width:100%;margin:5px 0}
.fields{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
button,.btn{display:inline-block;background:#234b70;color:white;padding:10px 16px;border:0;border-radius:6px;text-decoration:none;cursor:pointer}
button:hover,.btn:hover{background:#173651}
.search{display:flex;gap:8px;max-width:500px}
.search input{flex:1}
table{width:100%;border-collapse:collapse;margin-top:15px}
th,td{padding:12px;border:1px solid #e0e5eb;text-align:left}
th{background:#234b70;color:white}
tr:nth-child(even){background:#f6f8fb}
.actions{display:flex;gap:7px;align-items:center}
.edit{background:#16835b}
.delete{background:#bd3434}
.alert{padding:12px;border-radius:6px;margin:12px 0;background:#e6f5ec;color:#17663b}
.error{background:#fdeaea;color:#a11}
.muted{color:#687789}
@media(max-width:700px){.fields{grid-template-columns:1fr} .container{padding:15px;overflow-x:auto}}
</style>
</head>
<body>
<div class="container">
<h1>Student Records Management</h1>
<p class="muted">MongoDB and PHP CRUD Application</p>

<?php if ($message): ?><div class="alert"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<h2>Add New Student</h2>
<form method="POST">
<input type="hidden" name="action" value="add">
<div class="fields">
<input name="roll_no" placeholder="Roll Number *" required>
<input name="name" placeholder="Student Name *" required>
<input name="email" type="email" placeholder="Email">
<input name="course" placeholder="Course">
<input name="semester" type="number" min="1" max="8" placeholder="Semester (1–8)" required>
<input name="cgpa" type="number" min="0" max="4" step="0.01" placeholder="CGPA (0–4)" required>
</div>
<button type="submit">Add Student</button>
</form>

<hr>
<h2>Search Students</h2>
<form method="GET" class="search">
<input name="search" value="<?= e($search) ?>" placeholder="Search by student name">
<button type="submit">Search</button>
<a class="btn" href="index.php">Show All</a>
</form>

<h2>Student List (<?= count($students) ?>)</h2>
<table>
<thead><tr>
<th>Roll No</th><th>Name</th><th>Email</th><th>Course</th><th>Semester</th><th>CGPA</th><th>Actions</th>
</tr></thead>
<tbody>
<?php foreach ($students as $s): ?>
<tr>
<td><?= e($s->roll_no ?? "—") ?></td>
<td><?= e($s->name ?? "") ?></td>
<td><?= e($s->email ?? "") ?></td>
<td><?= e($s->course ?? "") ?></td>
<td><?= e($s->semester ?? "—") ?></td>
<td><?= e($s->cgpa ?? "—") ?></td>
<td><div class="actions">
<a class="btn edit" href="edit.php?id=<?= e($s->_id) ?>">Edit</a>
<form method="POST" style="margin:0" onsubmit="return confirm('Are you sure you want to delete this student?');">
<input type="hidden" name="action" value="delete">
<input type="hidden" name="id" value="<?= e($s->_id) ?>">
<button class="delete" type="submit">Delete</button>
</form>
</div></td>
</tr>
<?php endforeach; ?>
<?php if (!$students): ?><tr><td colspan="7">No students found.</td></tr><?php endif; ?>
</tbody>
</table>
</div>
</body>
</html>
