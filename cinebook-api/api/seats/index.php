<?php
require_once __DIR__ . "/../../config/database.php";

header("Content-Type: application/json; charset=UTF-8");

$showtimeId = $_GET['showtime_id'] ?? null;
$sessionId = $_GET['session_id'] ?? '';
if (!$showtimeId) {
    http_response_code(400);
    echo json_encode(["error" => "Missing showtime_id"]);
    exit;
}

/* ===== LẤY ROOM ID ===== */
$stmt = $pdo->prepare("
    SELECT room_id
    FROM showtimes
    WHERE id = ?
");
$stmt->execute([$showtimeId]);
$showtime = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$showtime) {
    http_response_code(404);
    echo json_encode(["error" => "Showtime not found"]);
    exit;
}

$roomId = $showtime['room_id'];

/* ===== LẤY DANH SÁCH GHẾ ===== */
$sql = "
SELECT 
    s.id,
    s.seat_code,
    s.type,
    CASE
        WHEN bs.seat_id IS NOT NULL THEN 'booked'
        WHEN sh.seat_id IS NOT NULL AND sh.session_id = :session_id THEN 'holding_me'
        WHEN sh.seat_id IS NOT NULL THEN 'holding'
        ELSE 'available'
    END AS status
FROM seats s
LEFT JOIN booking_seats bs
    ON bs.seat_id = s.id
   AND bs.showtime_id = :showtime_id
LEFT JOIN seat_holds sh
    ON sh.seat_id = s.id
   AND sh.showtime_id = :showtime_id
   AND sh.hold_until > NOW()
WHERE s.room_id = :room_id
ORDER BY s.seat_code
";



$stmt = $pdo->prepare($sql);
$stmt->execute([
    'showtime_id' => $showtimeId,
    'room_id'     => $roomId,
    'session_id'  => $sessionId
]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
