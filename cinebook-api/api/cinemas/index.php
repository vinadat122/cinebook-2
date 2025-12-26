<?php

require_once __DIR__ . "/../../config/database.php";

header("Content-Type: application/json; charset=UTF-8");

// Lấy movie_id từ query string
$movieId = $_GET['movie_id'] ?? null;

if (!$movieId) {
    http_response_code(400);
    echo json_encode([
        "error" => "movie_id is required"
    ]);
    exit;
}

// SQL: lấy rạp có chiếu phim này
$sql = "
    SELECT DISTINCT c.id, c.name, c.address, c.city
    FROM cinemas c
    JOIN rooms r ON r.cinema_id = c.id
    JOIN showtimes s ON s.room_id = r.id
    WHERE s.movie_id = ?
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$movieId]);

$cinemas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($cinemas);
