<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

// Database settings
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'task_manager');
define('DB_USER', 'root');
define('DB_PASS', '');

// Connect to database
function getDB(): PDO {

    static $pdo = null;

    if ($pdo === null) {

        $serverPdo = new PDO(
            "mysql:host=" . DB_HOST . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $serverPdo->exec(
            "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "`"
        );

        $pdo = new PDO(
            "mysql:host=" . DB_HOST .
            ";dbname=" . DB_NAME .
            ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS tasks (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(100) NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }

    return $pdo;
}

// Send JSON response
function respond($data, int $code = 200): void {

    http_response_code($code);

    echo json_encode($data);

    exit;
}

// Validate task
function validateTask(array $data): array {

    $errors = [];

    $title = trim($data['title'] ?? '');

    if ($title === '') {
        $errors[] = 'Title is required.';
    } elseif (strlen($title) < 2) {
        $errors[] = 'Title must be at least 2 characters.';
    } elseif (strlen($title) > 100) {
        $errors[] = 'Title must not exceed 100 characters.';
    }

    $allowed = ['pending', 'in_progress', 'done'];

    if (
        isset($data['status']) &&
        !in_array($data['status'], $allowed, true)
    ) {
        $errors[] = 'Invalid status.';
    }

    return $errors;
}

// GET: Read all tasks
function readTasks(): array {

    $pdo = getDB();

    $stmt = $pdo->query(
        "SELECT * FROM tasks ORDER BY created_at DESC, id DESC"
    );

    return $stmt->fetchAll();
}

// Find one task
function findTask(int $id): ?array {

    $pdo = getDB();

    $stmt = $pdo->prepare(
        "SELECT * FROM tasks WHERE id = :id"
    );

    $stmt->execute([
        ':id' => $id
    ]);

    $task = $stmt->fetch();

    return $task ?: null;
}

// POST: Create task
function saveTask(array $task): int {

    $pdo = getDB();

    $stmt = $pdo->prepare(
        "INSERT INTO tasks (title, status)
         VALUES (:title, :status)"
    );

    $stmt->execute([
        ':title' => trim($task['title']),
        ':status' => $task['status'] ?? 'pending'
    ]);

    return (int) $pdo->lastInsertId();
}

// PUT: Update task
function updateTask(int $id, array $task): void {

    $pdo = getDB();

    $stmt = $pdo->prepare(
        "UPDATE tasks
         SET title = :title,
             status = :status
         WHERE id = :id"
    );

    $stmt->execute([
        ':title' => trim($task['title']),
        ':status' => $task['status'] ?? 'pending',
        ':id' => $id
    ]);
}

// DELETE: Delete task
function deleteTask(int $id): void {

    $pdo = getDB();

    $stmt = $pdo->prepare(
        "DELETE FROM tasks WHERE id = :id"
    );

    $stmt->execute([
        ':id' => $id
    ]);
}

// Get request information
$method = $_SERVER['REQUEST_METHOD'];

$input = json_decode(
    file_get_contents('php://input'),
    true
) ?? [];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Handle requests
try {

    switch ($method) {

        case 'GET':

            respond(readTasks());

            break;

        case 'POST':

            $errors = validateTask($input);

            if ($errors) {
                respond(['errors' => $errors], 400);
            }

            $newId = saveTask($input);

            respond(findTask($newId), 201);

            break;

        case 'PUT':

            if (!$id || $id < 1) {
                respond(['error' => 'Valid task ID is required.'], 400);
            }

            $errors = validateTask($input);

            if ($errors) {
                respond(['errors' => $errors], 400);
            }

            if (!findTask($id)) {
                respond(['error' => 'Task not found.'], 404);
            }

            updateTask($id, $input);

            respond(findTask($id));

            break;

        case 'DELETE':

            if (!$id || $id < 1) {
                respond(['error' => 'Valid task ID is required.'], 400);
            }

            if (!findTask($id)) {
                respond(['error' => 'Task not found.'], 404);
            }

            deleteTask($id);

            respond([
                'message' => 'Task deleted successfully.'
            ]);

            break;

        default:

            respond([
                'error' => 'Method not allowed.'
            ], 405);
    }

} catch (PDOException $e) {

    respond([
        'error' => 'Database error: ' . $e->getMessage()
    ], 500);
}
