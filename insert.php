<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$course = trim($_POST['course'] ?? '');

$errors = [];

if ($fullName === '' || mb_strlen($fullName) < 2) {
    $errors['full_name'] = 'Name must be at least 2 characters.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please provide a valid email address.';
}

if ($course === '') {
    $errors['course'] = 'Course is required.';
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = [
        'full_name' => $fullName,
        'email' => $email,
        'course' => $course,
    ];
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Please correct the highlighted errors.'];
    header('Location: index.php');
    exit;
}

try {
    $conn = require __DIR__ . '/db_connect.php';
    $stmt = $conn->prepare('INSERT INTO students (full_name, email, course, created_at) VALUES (?, ?, ?, NOW())');
    $stmt->bind_param('sss', $fullName, $email, $course);
    $stmt->execute();

    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Student added successfully!'];
} catch (mysqli_sql_exception $exception) {
    if ($exception->getCode() === 1062) {
        $errors['email'] = 'That email is already registered.';
        $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Please fix the highlighted errors.'];
    } else {
        error_log('Student insert failed: ' . $exception->getMessage());
        $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Unexpected error adding the student. Please try again.'];
    }

    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = [
        'full_name' => $fullName,
        'email' => $email,
        'course' => $course,
    ];
} finally {
    if (isset($stmt) && $stmt instanceof mysqli_stmt) {
        $stmt->close();
    }

    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}

header('Location: index.php');
exit;
