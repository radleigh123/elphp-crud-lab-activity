<?php
function fetchStudents(string $sort = 'created_at', string $direction = 'desc'): array
{
    $sortMap = [
        'name' => 'full_name',
        'email' => 'email',
        'created_at' => 'created_at',
    ];

    $sortKey = strtolower($sort);
    $column = $sortMap[$sortKey] ?? $sortMap['created_at'];
    $directionKey = strtolower($direction) === 'asc' ? 'asc' : 'desc';

    $conn = require __DIR__ . '/db_connect.php';

    $sql = sprintf(
        'SELECT id, full_name, email, course, created_at FROM students ORDER BY %s %s',
        $column,
        strtoupper($directionKey)
    );

    try {
        $result = $conn->query($sql);
        $students = $result->fetch_all(MYSQLI_ASSOC);
    } finally {
        $conn->close();
    }

    $sortUsed = array_search($column, $sortMap, true) ?: 'created_at';

    return [
        'students' => $students,
        'sort' => $sortUsed,
        'direction' => $directionKey,
    ];
}

if (!debug_backtrace()) {
    $sort = $_GET['sort'] ?? 'created_at';
    $direction = $_GET['direction'] ?? 'desc';
    header('Content-Type: application/json');
    echo json_encode(fetchStudents($sort, $direction));
}
