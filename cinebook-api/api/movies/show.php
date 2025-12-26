<?php
require_once __DIR__ . "/../../config/database.php";

header("Content-Type: application/json; charset=UTF-8");

$id = $_GET['id'] ?? null;

if (!$id) {
  http_response_code(400);
  echo json_encode(["error" => "Missing movie id"]);
  exit;
}

// MOVIE
$stmt = $pdo->prepare("SELECT * FROM movies WHERE id = ?");
$stmt->execute([$id]);
$movie = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$movie) {
  http_response_code(404);
  echo json_encode(["error" => "Movie not found"]);
  exit;
}

// GENRES
$genreStmt = $pdo->prepare("
  SELECT g.name
  FROM genres g
  JOIN movie_genres mg ON mg.genre_id = g.id
  WHERE mg.movie_id = ?
");
$genreStmt->execute([$id]);
$movie['genre'] = $genreStmt->fetchAll(PDO::FETCH_COLUMN);

// LANGUAGES
$langStmt = $pdo->prepare("
  SELECT l.name
  FROM languages l
  JOIN movie_languages ml ON ml.language_id = l.id
  WHERE ml.movie_id = ?
");
$langStmt->execute([$id]);
$movie['language'] = $langStmt->fetchAll(PDO::FETCH_COLUMN);

// CAST & DIRECTOR
$peopleStmt = $pdo->prepare("
  SELECT p.name, p.role
  FROM people p
  JOIN movie_people mp ON mp.person_id = p.id
  WHERE mp.movie_id = ?
");
$peopleStmt->execute([$id]);

$movie['cast'] = [];
$movie['director'] = null;

foreach ($peopleStmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
  if ($p['role'] === 'actor') $movie['cast'][] = $p['name'];
  if ($p['role'] === 'director') $movie['director'] = $p['name'];
}

echo json_encode($movie);
