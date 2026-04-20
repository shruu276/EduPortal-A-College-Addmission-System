<?php
require 'config/db.php';
$stmt = $pdo->query("SELECT * FROM courses");
$courses = $stmt->fetchAll();
print_r($courses);
