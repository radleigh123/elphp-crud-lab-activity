<?php
session_start();

require_once __DIR__ . '/select.php';

$sort = $_GET['sort'] ?? 'name';
$direction = $_GET['direction'] ?? 'asc';

$result = fetchStudents($sort, $direction);
$students = $result['students'];
$currentSort = $result['sort'];
$currentDirection = $result['direction'];

$flash = $_SESSION['flash'] ?? null;
$errors = $_SESSION['errors'] ?? [];
$old = $_SESSION['old'] ?? ['full_name' => '', 'email' => '', 'course' => ''];

unset($_SESSION['flash'], $_SESSION['errors'], $_SESSION['old']);

function sortUrl(string $field, string $currentSort, string $currentDirection): string
{
    $direction = ($currentSort === $field && $currentDirection === 'asc') ? 'desc' : 'asc';
    return '?sort=' . urlencode($field) . '&direction=' . $direction;
}

function sortIcon(string $field, string $currentSort, string $currentDirection): string
{
    if ($currentSort !== $field) {
        return '';
    }

    return $currentDirection === 'asc' ? '&#8593;' : '&#8595;';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Directory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        body {
            background: #f4f6f9;
        }

        .table thead th {
            cursor: pointer;
        }
    </style>
</head>

<body>
    <div class="container py-5">
        <div class="row mb-4">
            <div class="col">
                <h1 class="display-5 fw-bold text-center text-primary">Student Management</h1>
                <p class="text-center text-muted">Add, review, and maintain your student records seamlessly.</p>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <strong>Add New Student</strong>
                    </div>
                    <div class="card-body">
                        <form class="needs-validation" novalidate action="insert.php" method="post">
                            <div class="mb-3">
                                <label for="full_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                                    id="full_name" name="full_name" placeholder="Jane Doe" required minlength="2"
                                    value="<?= htmlspecialchars($old['full_name'] ?? '') ?>">
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars($errors['full_name'] ?? 'Please provide a name (at least 2 characters).') ?>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                                    id="email" name="email" placeholder="jane@example.com" required
                                    value="<?= htmlspecialchars($old['email'] ?? '') ?>">
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars($errors['email'] ?? 'Please enter a valid email address.') ?>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="course" class="form-label">Course</label>
                                <input type="text" class="form-control <?= isset($errors['course']) ? 'is-invalid' : '' ?>"
                                    id="course" name="course" placeholder="Computer Science" required
                                    value="<?= htmlspecialchars($old['course'] ?? '') ?>">
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars($errors['course'] ?? 'Please enter a course.') ?>
                                </div>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Add Student</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
                        <strong>Student Directory</strong>
                        <span class="text-muted small">Sorted by <?= htmlspecialchars($currentSort) ?>
                            (<?= htmlspecialchars($currentDirection) ?>)</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col"><a class="text-decoration-none text-dark"
                                                href="<?= sortUrl('name', $currentSort, $currentDirection) ?>">Name
                                                <span class="ms-1 text-muted"><?= sortIcon('name', $currentSort, $currentDirection) ?></span>
                                            </a></th>
                                        <th scope="col"><a class="text-decoration-none text-dark"
                                                href="<?= sortUrl('email', $currentSort, $currentDirection) ?>">Email
                                                <span class="ms-1 text-muted"><?= sortIcon('email', $currentSort, $currentDirection) ?></span>
                                            </a></th>
                                        <th scope="col">Course</th>
                                        <th scope="col">Added</th>
                                        <th scope="col" class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($students) === 0): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No students found. Add the first one above!</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($students as $student): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($student['full_name']) ?></td>
                                                <td><?= htmlspecialchars($student['email']) ?></td>
                                                <td><?= htmlspecialchars($student['course']) ?></td>
                                                <td><?= htmlspecialchars(date('M j, Y', strtotime($student['created_at'] ?? 'now'))) ?></td>
                                                <td class="text-end">
                                                    <a class="btn btn-sm btn-outline-secondary"
                                                        href="update.php?id=<?= urlencode($student['id']) ?>">Edit</a>
                                                    <button type="button" class="btn btn-sm btn-outline-danger ms-1" data-bs-toggle="modal"
                                                        data-bs-target="#deleteModal"
                                                        data-student-id="<?= htmlspecialchars($student['id']) ?>"
                                                        data-student-name="<?= htmlspecialchars($student['full_name']) ?>">
                                                        Delete
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to remove <strong id="studentName"></strong> from the directory?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="post" action="delete.php" id="deleteForm">
                        <input type="hidden" name="id" id="studentId">
                        <button type="submit" class="btn btn-danger">Yes, delete</button>
                    </form>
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

        const deleteModal = document.getElementById('deleteModal');
        if (deleteModal) {
            deleteModal.addEventListener('show.bs.modal', event => {
                const button = event.relatedTarget;
                const studentId = button.getAttribute('data-student-id');
                const studentName = button.getAttribute('data-student-name');

                document.getElementById('studentId').value = studentId;
                document.getElementById('studentName').textContent = studentName;
            });
        }
    </script>
</body>

</html>