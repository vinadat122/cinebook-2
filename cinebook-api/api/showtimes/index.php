<?php
require_once __DIR__ . "/../../config/database.php";

header("Content-Type: application/json; charset=UTF-8");

$movieId  = $_GET['movie_id'] ?? null;
$cinemaId = $_GET['cinema_id'] ?? null;
$date     = $_GET['date'] ?? null;

if (!$movieId || !$cinemaId) {
    http_response_code(400);
    echo json_encode([
        "error" => "movie_id and cinema_id are required"
    ]);
    exit;
}

$sql = "
    SELECT 
        s.id,
        s.show_date,
        s.show_time,
        s.price,
        r.name AS room_name
    FROM showtimes s
    JOIN rooms r ON r.id = s.room_id
    JOIN cinemas c ON c.id = r.cinema_id
    WHERE s.movie_id = ?
      AND c.id = ?
";

$params = [$movieId, $cinemaId];

if ($date) {
    $sql .= " AND s.show_date = ?";
    $params[] = $date;
}

$sql .= " ORDER BY s.show_time";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
