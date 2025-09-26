<?php
session_start();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$idParam = $_GET['id'] ?? $_POST['id'] ?? null;
if ($idParam === null || !ctype_digit((string)$idParam)) {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Invalid student identifier.'];
    header('Location: index.php');
    exit;
}

$id = (int)$idParam;
$errors = [];
$status = null;
$student = [
    'id' => $id,
    'full_name' => '',
    'email' => '',
    'course' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student['full_name'] = trim($_POST['full_name'] ?? '');
    $student['email'] = trim($_POST['email'] ?? '');
    $student['course'] = trim($_POST['course'] ?? '');

    if ($student['full_name'] === '' || mb_strlen($student['full_name']) < 2) {
        $errors['full_name'] = 'Name must be at least 2 characters.';
    }

    if (!filter_var($student['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please provide a valid email address.';
    }

    if ($student['course'] === '') {
        $errors['course'] = 'Course is required.';
    }

    if (empty($errors)) {
        try {
            $conn = require __DIR__ . '/db_connect.php';
            $stmt = $conn->prepare('UPDATE students SET full_name = ?, email = ?, course = ? WHERE id = ?');
            $stmt->bind_param('sssi', $student['full_name'], $student['email'], $student['course'], $id);
            $stmt->execute();

            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Student updated successfully.'];
            header('Location: index.php');
            exit;
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() === 1062) {
                $errors['email'] = 'That email is already registered to another student.';
                $status = ['type' => 'danger', 'message' => 'Please resolve the highlighted issues before saving.'];
            } else {
                error_log('Student update failed: ' . $exception->getMessage());
                $status = ['type' => 'danger', 'message' => 'Unexpected error updating the student. Please try again.'];
            }
        } finally {
            if (isset($stmt) && $stmt instanceof mysqli_stmt) {
                $stmt->close();
            }

            if (isset($conn) && $conn instanceof mysqli) {
                $conn->close();
            }
        }
    } else {
        $status = ['type' => 'danger', 'message' => 'Please resolve the highlighted issues before saving.'];
    }
} else {
    try {
        $conn = require __DIR__ . '/db_connect.php';
        $stmt = $conn->prepare('SELECT id, full_name, email, course FROM students WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $record = $result->fetch_assoc();

        if (!$record) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Student not found.'];
            header('Location: index.php');
            exit;
        }

        $student = $record;
    } finally {
        if (isset($stmt) && $stmt instanceof mysqli_stmt) {
            $stmt->close();
        }

        if (isset($conn) && $conn instanceof mysqli) {
            $conn->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        body {
            background: #f4f6f9;
        }
    </style>
</head>

<body>
    <div class="container py-5">
        <div class="row mb-4">
            <div class="col-lg-8 mx-auto">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h1 class="h3 mb-0">Edit Student</h1>
                    <a href="index.php" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>

                <?php if ($flash): ?>
                    <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($flash['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if ($status): ?>
                    <div class="alert alert-<?= htmlspecialchars($status['type']) ?>" role="alert">
                        <?= htmlspecialchars($status['message']) ?>
                    </div>
                <?php endif; ?>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <form class="needs-validation" novalidate method="post" action="update.php">
                            <input type="hidden" name="id" value="<?= htmlspecialchars((string)$student['id']) ?>">

                            <div class="mb-3">
                                <label for="full_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                                    id="full_name" name="full_name" required minlength="2"
                                    value="<?= htmlspecialchars($student['full_name'] ?? '') ?>">
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars($errors['full_name'] ?? 'Please enter at least 2 characters.') ?>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                                    id="email" name="email" required
                                    value="<?= htmlspecialchars($student['email'] ?? '') ?>">
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars($errors['email'] ?? 'Please provide a valid email address.') ?>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="course" class="form-label">Course</label>
                                <input type="text" class="form-control <?= isset($errors['course']) ? 'is-invalid' : '' ?>"
                                    id="course" name="course" required
                                    value="<?= htmlspecialchars($student['course'] ?? '') ?>">
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars($errors['course'] ?? 'Course is required.') ?>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <a href="index.php" class="btn btn-light">Cancel</a>
                                <button type="submit" class="btn btn-primary">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
    <script>
        (() => {
            'use strict';
            const forms = document.querySelectorAll('.needs-validation');
            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }

                    form.classList.add('was-validated');
                }, false);
            });
        })();
    </script>
</body>

</html>