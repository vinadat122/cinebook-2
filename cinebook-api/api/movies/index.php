<?php
require_once __DIR__ . "/../../config/database.php";

header("Content-Type: application/json; charset=UTF-8");

$id = $_GET['id'] ?? null;

if ($id) {
  // ===== MOVIE DETAIL =====
  $stmt = $pdo->prepare("
    SELECT 
      m.*,
      GROUP_CONCAT(DISTINCT g.name) AS genres,
      GROUP_CONCAT(DISTINCT l.name) AS languages
    FROM movies m
    LEFT JOIN movie_genres mg ON m.id = mg.movie_id
    LEFT JOIN genres g ON mg.genre_id = g.id
    LEFT JOIN movie_languages ml ON m.id = ml.movie_id
    LEFT JOIN languages l ON ml.language_id = l.id
    WHERE m.id = ?
    GROUP BY m.id
  ");
  $stmt->execute([$id]);
  $movie = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$movie) {
    http_response_code(404);
    echo json_encode(["message" => "Movie not found"]);
    exit;
  }

  $movie['genre'] = $movie['genres']
    ? explode(',', $movie['genres'])
    : [];
  $movie['language'] = $movie['languages']
    ? explode(',', $movie['languages'])
    : [];

  unset($movie['genres'], $movie['languages']);

  echo json_encode($movie);
  exit;
}

// ===== MOVIE LIST =====
$stmt = $pdo->query("
  SELECT 
    m.id,
    m.title,
    m.poster,
    m.duration,
    m.age_rating,
    m.status,
    GROUP_CONCAT(DISTINCT g.name) AS genres
  FROM movies m
  LEFT JOIN movie_genres mg ON m.id = mg.movie_id
  LEFT JOIN genres g ON mg.genre_id = g.id
  GROUP BY m.id
  ORDER BY m.created_at DESC
");

$movies = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
  $row['genre'] = $row['genres']
    ? explode(',', $row['genres'])
    : [];
  unset($row['genres']);
  $movies[] = $row;
}

echo json_encode($movies);
