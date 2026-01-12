<?php
require_once 'config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? $input['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'getTracks':
                    getTracks();
                    break;
                case 'getPopularTracks':
                    $category = $_GET['category'] ?? 'all';
                    getPopularTracks($category);
                    break;
                case 'searchTracks':
                    $query = $_GET['query'] ?? '';
                    $category = $_GET['category'] ?? 'all';
                    searchTracks($query, $category);
                    break;
                case 'getTrack':
                    $id = $_GET['id'] ?? 0;
                    getTrack($id);
                    break;
                case 'getCategories':
                    getCategories();
                    break;
                default:
                    http_response_code(400);
                    echo json_encode(['error' => 'Invalid action']);
            }
            break;
            
        case 'POST':
            switch ($action) {
                case 'addTrack':
                    addTrack($input);
                    break;
                case 'recordPlay':
                    $track_id = $input['track_id'] ?? 0;
                    $duration = $input['duration'] ?? 0;
                    $current_time = $input['current_time'] ?? 0;
                    recordPlay($track_id, $duration, $current_time);
                    break;
                default:
                    http_response_code(400);
                    echo json_encode(['error' => 'Invalid action']);
            }
            break;
            
        case 'PUT':
            $id = $_GET['id'] ?? 0;
            updateTrack($id, $input);
            break;
            
        case 'DELETE':
            $id = $_GET['id'] ?? 0;
            deleteTrack($id);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function getTracks() {
    global $pdo;
    $stmt = $pdo->query("SELECT t.*, c.name as category_name FROM tracks t LEFT JOIN categories c ON t.category_id = c.id ORDER BY t.created_at DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

function getPopularTracks($category = 'all') {
    global $pdo;
    
    if ($category === 'all') {
        $stmt = $pdo->query("SELECT t.*, c.name as category_name FROM tracks t LEFT JOIN categories c ON t.category_id = c.id ORDER BY t.play_count DESC LIMIT 20");
    } elseif ($category === 'HITS') {
        $stmt = $pdo->query("SELECT t.*, c.name as category_name FROM tracks t LEFT JOIN categories c ON t.category_id = c.id WHERE t.is_global_hits = 1 ORDER BY t.play_count DESC LIMIT 20");
    } else {
        $stmt = $pdo->prepare("SELECT t.*, c.name as category_name FROM tracks t LEFT JOIN categories c ON t.category_id = c.id WHERE c.name = ? ORDER BY t.play_count DESC LIMIT 20");
        $stmt->execute([$category]);
    }
    
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

function searchTracks($query, $category = 'all') {
    global $pdo;
    
    if (empty($query)) {
        getPopularTracks($category);
        return;
    }
    
    if ($category === 'all') {
        $stmt = $pdo->prepare("SELECT t.*, c.name as category_name FROM tracks t LEFT JOIN categories c ON t.category_id = c.id WHERE t.name LIKE ? OR t.artist LIKE ? ORDER BY t.play_count DESC");
        $searchTerm = "%$query%";
        $stmt->execute([$searchTerm, $searchTerm]);
    } elseif ($category === 'HITS') {
        $stmt = $pdo->prepare("SELECT t.*, c.name as category_name FROM tracks t LEFT JOIN categories c ON t.category_id = c.id WHERE (t.name LIKE ? OR t.artist LIKE ?) AND t.is_global_hits = 1 ORDER BY t.play_count DESC");
        $searchTerm = "%$query%";
        $stmt->execute([$searchTerm, $searchTerm]);
    } else {
        $stmt = $pdo->prepare("SELECT t.*, c.name as category_name FROM tracks t LEFT JOIN categories c ON t.category_id = c.id WHERE (t.name LIKE ? OR t.artist LIKE ?) AND c.name = ? ORDER BY t.play_count DESC");
        $searchTerm = "%$query%";
        $stmt->execute([$searchTerm, $searchTerm, $category]);
    }
    
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

function getTrack($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT t.*, c.name as category_name FROM tracks t LEFT JOIN categories c ON t.category_id = c.id WHERE t.id = ?");
    $stmt->execute([$id]);
    $track = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($track) {
        echo json_encode($track);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Track not found']);
    }
}

function getCategories() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

function addTrack($data) {
    global $pdo;
    
    if (empty($data['name']) || empty($data['artist']) || empty($data['url'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        return;
    }
    
    $stmt = $pdo->prepare("INSERT INTO tracks (name, artist, url, album_art, category_id, is_global_hits) VALUES (?, ?, ?, ?, ?, ?)");
    $result = $stmt->execute([
        $data['name'], 
        $data['artist'], 
        $data['url'], 
        $data['album_art'] ?? null,
        $data['category_id'] ?? null,
        false
    ]);
    
    if ($result) {
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to add track']);
    }
}

function updateTrack($id, $data) {
    global $pdo;
    
    if (empty($id)) {
        http_response_code(400);
        echo json_encode(['error' => 'Track ID required']);
        return;
    }
    
    $stmt = $pdo->prepare("UPDATE tracks SET name = ?, artist = ?, url = ?, album_art = ?, category_id = ? WHERE id = ?");
    $result = $stmt->execute([
        $data['name'], 
        $data['artist'], 
        $data['url'], 
        $data['album_art'] ?? null,
        $data['category_id'] ?? null,
        $id
    ]);
    
    echo json_encode(['success' => $result]);
}

function deleteTrack($id) {
    global $pdo;
    
    if (empty($id)) {
        http_response_code(400);
        echo json_encode(['error' => 'Track ID required']);
        return;
    }
    
    $stmt = $pdo->prepare("DELETE FROM tracks WHERE id = ?");
    $result = $stmt->execute([$id]);
    
    echo json_encode(['success' => $result]);
}

function recordPlay($track_id, $duration, $current_time) {
    global $pdo;
    
    if (empty($track_id)) {
        http_response_code(400);
        echo json_encode(['error' => 'Track ID required']);
        return;
    }
    
    if ($current_time < ($duration / 2)) {
        echo json_encode(['success' => false, 'message' => 'Play not counted - insufficient listening time']);
        return;
    }
    
    $stmt = $pdo->prepare("INSERT INTO user_plays (track_id) VALUES (?)");
    $stmt->execute([$track_id]);
    
    $stmt = $pdo->prepare("UPDATE tracks SET play_count = play_count + 1 WHERE id = ?");
    $stmt->execute([$track_id]);
    
    $stmt = $pdo->prepare("SELECT play_count FROM tracks WHERE id = ?");
    $stmt->execute([$track_id]);
    $track = $stmt->fetch();
    
    if ($track && $track['play_count'] >= 1000) {
        $stmt = $pdo->prepare("UPDATE tracks SET is_global_hits = 1 WHERE id = ?");
        $stmt->execute([$track_id]);
    }
    
    echo json_encode(['success' => true]);
}
?>