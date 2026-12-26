<?php
$manager = new MongoDB\Driver\Manager("mongodb://localhost:27017");

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

try {
    $manager->executeCommand("university", new MongoDB\Driver\Command([
        "createIndexes" => "students",
        "indexes" => [[
            "key" => ["roll_no" => 1],
            "name" => "roll_no_unique",
            "unique" => true,
            "sparse" => true
        ]]
    ]));
} catch (Throwable $ex) {
    error_log($ex->getMessage());
}
?>
