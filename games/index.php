<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require("../db.php");

$request_uri = $_SERVER['REQUEST_URI'];


// ---- GAMES ROUTES ----


// GET /games — get all games
if ($_SERVER["REQUEST_METHOD"] === "GET" && preg_match('#/games/?$#', $request_uri)) {
    $stmt = $conn->prepare("SELECT * FROM games ORDER BY id");
    $stmt->execute();
    $games = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($games as &$game) {
        $game["url"] = "http://localhost/horrorlist/games/" . $game["id"];
        $game["characters_url"] = "http://localhost/horrorlist/games/" . $game["id"] . "/characters";
    }

    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["results" => $games]);
    exit;
}

// GET /games/{id} — get a single game
if ($_SERVER["REQUEST_METHOD"] === "GET" && preg_match('#/games/(\d+)$#', $request_uri, $matches)) {
    $game_id = intval($matches[1]);

    $stmt = $conn->prepare("SELECT * FROM games WHERE id = :id");
    $stmt->bindValue(':id', $game_id, PDO::PARAM_INT);
    $stmt->execute();
    $game = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$game) {
        http_response_code(404);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(["error" => "Game not found"]);
        exit;
    }

    $game["characters_url"] = "http://localhost/horrorlist/games/" . $game["id"] . "/characters";

    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($game);
    exit;
}

// POST /games — create a new game
if ($_SERVER["REQUEST_METHOD"] === "POST" && preg_match('#/games/?$#', $request_uri)) {
    $stmt = $conn->prepare("
        INSERT INTO games (name, description, price, year, img, pegi, review_rating)
        VALUES (:name, :description, :price, :year, :img, :pegi, :review_rating)
    ");

    $stmt->bindParam(':name', $_POST['name']);
    $stmt->bindParam(':description', $_POST['description']);
    $stmt->bindParam(':price', $_POST['price']);
    $stmt->bindParam(':year', $_POST['year']);
    $stmt->bindParam(':img', $_POST['img']);
    $stmt->bindParam(':pegi', $_POST['pegi']);
    $stmt->bindParam(':review_rating', $_POST['review_rating']);

    $stmt->execute();

    http_response_code(201);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["message" => "Game created successfully"]);
    exit;
}

// PUT /games/{id} — update a game
if ($_SERVER["REQUEST_METHOD"] === "PUT" && preg_match('#/games/(\d+)$#', $request_uri, $matches)) {
    $game_id = intval($matches[1]);
    parse_str(file_get_contents("php://input"), $body);

    $stmt = $conn->prepare("
        UPDATE games
        SET name = :name,
            description = :description,
            price = :price,
            year = :year,
            img = :img,
            pegi = :pegi,
            review_rating = :review_rating
        WHERE id = :id
    ");

    $stmt->bindValue(":name", $body["name"] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(":description", $body["description"] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(":price", $body["price"] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(":year", $body["year"] ?? null, PDO::PARAM_INT);
    $stmt->bindValue(":img", $body["img"] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(":pegi", $body["pegi"] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(":review_rating", $body["review_rating"] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(":id", $game_id, PDO::PARAM_INT);

    $stmt->execute();

    http_response_code(200);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["message" => "Game updated successfully"]);
    exit;
}

// DELETE /games/{id} — delete a game
if ($_SERVER["REQUEST_METHOD"] === "DELETE" && preg_match('#/games/(\d+)/?$#', $request_uri, $matches)) {
    $game_id = intval($matches[1]);

    $stmt = $conn->prepare("DELETE FROM games WHERE id = :id");
    $stmt->bindValue(":id", $game_id, PDO::PARAM_INT);
    $stmt->execute();

    http_response_code(204);
    exit;
}

//
// ---- CHARACTERS ROUTES ----
//

// POST /games/{id}/characters — create character
if ($_SERVER["REQUEST_METHOD"] === "POST" && preg_match('#/games/(\d+)/characters#', $request_uri, $matches)) {
    $game_id = intval($matches[1]);

    $stmt = $conn->prepare("
        INSERT INTO characters 
        (game_id, name, description, story, apperance, abilities, trivia, role, img_id)
        VALUES (:game_id, :name, :description, :story, :apperance, :abilities, :trivia, :role, :img_id)
    ");

    $stmt->bindParam(':game_id', $game_id, PDO::PARAM_INT);
    $stmt->bindParam(':name', $_POST['name']);
    $stmt->bindParam(':description', $_POST['description']);
    $stmt->bindParam(':story', $_POST['story']);
    $stmt->bindParam(':apperance', $_POST['apperance']);
    $stmt->bindParam(':abilities', $_POST['abilities']);
    $stmt->bindParam(':trivia', $_POST['trivia']);
    $stmt->bindParam(':role', $_POST['role']);
    $stmt->bindParam(':img_id', $_POST['img_id'], PDO::PARAM_INT);

    $stmt->execute();

    http_response_code(201);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["message" => "Character created successfully"]);
    exit;
}

// GET /games/{game_id}/characters/{character_id} — single character
if ($_SERVER["REQUEST_METHOD"] === "GET" && preg_match('#/games/(\d+)/characters/(\d+)$#', $request_uri, $matches)) {
    $game_id = intval($matches[1]);
    $character_id = intval($matches[2]);

    $stmt = $conn->prepare("
        SELECT c.id AS character_id, c.name, c.description, c.story, c.apperance, c.abilities, c.trivia, c.role,
               i.id AS image_id, i.name AS image_name, i.type AS image_type, i.url AS image_url
        FROM characters c
        LEFT JOIN images i ON c.img_id = i.id
        WHERE c.game_id = :game_id AND c.id = :character_id
    ");
    $stmt->bindValue(':game_id', $game_id, PDO::PARAM_INT);
    $stmt->bindValue(':character_id', $character_id, PDO::PARAM_INT);
    $stmt->execute();

    $character = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$character) {
        http_response_code(404);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(["error" => "Character not found"]);
        exit;
    }

    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($character);
    exit;
}

// GET /games/{id}/characters — all characters for a game
if ($_SERVER["REQUEST_METHOD"] === "GET" && preg_match('#/games/(\d+)/characters/?$#', $request_uri, $matches)) {
    $game_id = intval($matches[1]);

    $stmt = $conn->prepare("
        SELECT c.id AS character_id, c.name, c.description, c.story, c.apperance, c.abilities, c.trivia, c.role,
               i.id AS image_id, i.name AS image_name, i.type AS image_type, i.url AS image_url
        FROM characters c
        LEFT JOIN images i ON c.img_id = i.id
        WHERE c.game_id = :game_id
        ORDER BY c.id
    ");
    $stmt->bindValue(':game_id', $game_id, PDO::PARAM_INT);
    $stmt->execute();
    $characters = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(['results' => $characters]);
    exit;
}

// PUT /games/{game_id}/characters/{character_id} — update character
if ($_SERVER["REQUEST_METHOD"] === "PUT" && preg_match('#/games/(\d+)/characters/(\d+)#', $request_uri, $matches)) {
    $game_id = intval($matches[1]);
    $character_id = intval($matches[2]);

    parse_str(file_get_contents("php://input"), $body);

    $stmt = $conn->prepare("
        UPDATE characters
        SET name = :name,
            description = :description,
            story = :story,
            apperance = :apperance,
            abilities = :abilities,
            trivia = :trivia,
            role = :role,
            img_id = :img_id
        WHERE id = :character_id AND game_id = :game_id
    ");

    $stmt->bindValue(":name", $body["name"] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(":description", $body["description"] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(":story", $body["story"] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(":apperance", $body["apperance"] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(":abilities", $body["abilities"] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(":trivia", $body["trivia"] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(":role", $body["role"] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(":img_id", $body["img_id"] ?? null, PDO::PARAM_INT);
    $stmt->bindValue(":character_id", $character_id, PDO::PARAM_INT);
    $stmt->bindValue(":game_id", $game_id, PDO::PARAM_INT);

    $stmt->execute();

    http_response_code(200);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["message" => "Character updated successfully"]);
    exit;
}

// DELETE /games/{game_id}/characters/{character_id} — delete character
if ($_SERVER["REQUEST_METHOD"] === "DELETE" && preg_match('#/games/(\d+)/characters/(\d+)/?$#', $request_uri, $matches)) {
    $game_id = intval($matches[1]);
    $character_id = intval($matches[2]);

    $stmt = $conn->prepare("
        DELETE FROM characters
        WHERE id = :character_id AND game_id = :game_id
    ");
    $stmt->bindValue(":character_id", $character_id, PDO::PARAM_INT);
    $stmt->bindValue(":game_id", $game_id, PDO::PARAM_INT);
    $stmt->execute();

    http_response_code(204);
    exit;
}
