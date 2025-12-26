<?php
require_once __DIR__ . "/../../config/database.php";
header("Content-Type: application/json; charset=UTF-8");

$data = json_decode(file_get_contents("php://input"), true);

$userId     = $data['user_id'] ?? null;
$showtimeId = $data['showtime_id'] ?? null;
$seats      = $data['seats'] ?? [];
$total      = $data['total_amount'] ?? null;
$sessionId  = $data['session_id'] ?? null;

if (!$userId || !$showtimeId || empty($seats) || !$sessionId) {
    http_response_code(400);
    echo json_encode(["error" => "Missing data"]);
    exit;
}

try {
    $pdo->beginTransaction();

    /* 1️⃣ TẠO BOOKING */
    $stmt = $pdo->prepare("
        INSERT INTO bookings (user_id, showtime_id, total_amount, status)
        VALUES (?, ?, ?, 'paid')
    ");
    $stmt->execute([$userId, $showtimeId, $total]);

    $bookingId = $pdo->lastInsertId();

    /* 2️⃣ GHI BOOKING_SEATS */
    $stmtSeat = $pdo->prepare("
        INSERT INTO booking_seats (booking_id, showtime_id, seat_id, status)
        VALUES (?, ?, ?, 'confirmed')
    ");

    foreach ($seats as $seatId) {
        $stmtSeat->execute([$bookingId, $showtimeId, $seatId]);
    }

    /* 3️⃣ XÓA SEAT HOLD */
    $stmt = $pdo->prepare("
        DELETE FROM seat_holds
        WHERE session_id = ? AND showtime_id = ?
    ");
    $stmt->execute([$sessionId, $showtimeId]);

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "booking_id" => $bookingId
    ]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(409);
    echo json_encode([
        "error" => "Booking failed",
        "message" => $e->getMessage()
    ]);
}
