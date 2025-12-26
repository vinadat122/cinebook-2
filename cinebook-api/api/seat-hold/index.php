<?php
require_once __DIR__ . "/../../config/database.php";

header("Content-Type: application/json; charset=UTF-8");

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$action     = $data['action'] ?? null;
$showtimeId = $data['showtime_id'] ?? null;
$seatId     = $data['seat_id'] ?? null;
$sessionId  = $data['session_id'] ?? null;
$userId     = $data['user_id'] ?? null;

if (!$action || !$showtimeId || !$seatId || !$sessionId) {
    http_response_code(400);
    echo json_encode(["error" => "Missing fields"]);
    exit;
}

/* ===== GIỮ GHẾ ===== */
if ($action === "hold") {
    try {
        $stmt = $pdo->prepare("CALL hold_seat(?, ?, ?, ?, ?)");
        $stmt->execute([
            $showtimeId,
            $seatId,
            $sessionId,
            $userId,
            5
        ]);

        echo json_encode(["success" => true]);
    } catch (PDOException $e) {
        http_response_code(409);
        echo json_encode(["error" => "Seat already held"]);
    }
    exit;
}

/* ===== BỎ GIỮ GHẾ ===== */
if ($action === "release") {
    $stmt = $pdo->prepare("
        DELETE FROM seat_holds
        WHERE showtime_id = ?
          AND seat_id = ?
          AND session_id = ?
    ");
    $stmt->execute([$showtimeId, $seatId, $sessionId]);

    echo json_encode(["success" => true]);
    exit;
}

http_response_code(400);
echo json_encode(["error" => "Invalid action"]);
