<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Invalid request method.'];
    header('Location: index.php');
    exit;
}

$id = $_POST['id'] ?? null;
if ($id === null || !ctype_digit((string)$id)) {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Invalid student identifier.'];
    header('Location: index.php');
    exit;
}

try {
    $conn = require __DIR__ . '/db_connect.php';
    $stmt = $conn->prepare('DELETE FROM students WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Student removed successfully.'];
    } else {
        $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Student not found or already deleted.'];
    }
} catch (mysqli_sql_exception $exception) {
    error_log('Student delete failed: ' . $exception->getMessage());
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Unable to delete student right now. Please try again.'];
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
