<?php
require_once 'config.php';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $stmt = $pdo->prepare("INSERT INTO tracks (name, artist, url, album_art, category_id) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$_POST['name'], $_POST['artist'], $_POST['url'], $_POST['album_art'], $_POST['category_id']]);
                header('Location: admin.php?success=added');
                exit;
                
            case 'edit':
                $stmt = $pdo->prepare("UPDATE tracks SET name = ?, artist = ?, url = ?, album_art = ?, category_id = ? WHERE id = ?");
                $stmt->execute([$_POST['name'], $_POST['artist'], $_POST['url'], $_POST['album_art'], $_POST['category_id'], $_POST['id']]);
                header('Location: admin.php?success=updated');
                exit;
                
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM tracks WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                header('Location: admin.php?success=deleted');
                exit;
                
            case 'addCategory':
                $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->execute([$_POST['category_name']]);
                header('Location: admin.php?success=category_added');
                exit;
                
            case 'deleteCategory':
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ? AND id > 5");
                $stmt->execute([$_POST['category_id']]);
                header('Location: admin.php?success=category_deleted');
                exit;
        }
    }
}

// Get all tracks with categories
$tracks = $pdo->query("SELECT t.*, c.name as category_name FROM tracks t LEFT JOIN categories c ON t.category_id = c.id ORDER BY t.created_at DESC")->fetchAll();

// Get all categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LokaBase Admin</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        :root {
            --primary-color: #1db954;
            --secondary-color: #191414;
            --accent-color: #1ed760;
            --text-light: #b3b3b3;
            --text-white: #ffffff;
            --glass-bg: rgba(30, 30, 30, 0.7);
        }

        body {
            background: linear-gradient(135deg, #0f0f0f 0%, #1a1a1a 100%);
            color: var(--text-white);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            min-height: 100vh;
        }

        .admin-container {
            max-width: 1200px;
            margin: 2rem auto;
            background: linear-gradient(145deg, #2a2a2a, #1a1a1a);
            border-radius: 30px;
            padding: 2rem;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
            backdrop-filter: blur(10px);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .logo {
            font-size: 2rem;
            font-weight: 900;
            background: linear-gradient(45deg, var(--primary-color), var(--accent-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .back-btn {
            background: var(--primary-color);
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: var(--accent-color);
            transform: translateY(-2px);
        }

        .section-title {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: var(--text-white);
        }

        .table-container {
            background: var(--glass-bg);
            border-radius: 20px;
            padding: 1.5rem;
            overflow-x: auto;
        }

        .table-dark {
            --bs-table-bg: transparent;
            --bs-table-border-color: rgba(255,255,255,0.1);
        }

        .table-dark th {
            border-bottom: 2px solid var(--primary-color);
            color: var(--primary-color);
            font-weight: 600;
        }

        .table-dark td {
            vertical-align: middle;
            color: var(--text-white);
        }

        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-primary:hover {
            background: var(--accent-color);
            border-color: var(--accent-color);
        }

        .album-art-small {
            width: 50px;
            height: 50px;
            border-radius: 5px;
            object-fit: cover;
        }

        .modal-content {
            background: var(--secondary-color);
            color: var(--text-white);
            border-radius: 15px;
        }

        .form-control, .form-control:focus {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: var(--text-white);
        }

        .alert-success {
            background: rgba(29, 185, 84, 0.2);
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        .play-count-badge {
            background: var(--primary-color);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 10px;
            font-size: 0.75rem;
        }

        .category-badge {
            background: var(--accent-color);
            color: var(--secondary-color);
            padding: 0.25rem 0.5rem;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .global-hits-badge {
            background: linear-gradient(45deg, #ff6b6b, #ffd93d);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .section-divider {
            border-top: 1px solid rgba(255,255,255,0.2);
            margin: 2rem 0;
            padding-top: 2rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="admin-container">
            <div class="header">
                <h1 class="logo">LOKABASE ADMIN</h1>
                <a href="index.html" class="back-btn">
                    <i class="bi bi-arrow-left"></i> Back to Player
                </a>
            </div>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php
                    switch ($_GET['success']) {
                        case 'added': echo 'Track added successfully!'; break;
                        case 'updated': echo 'Track updated successfully!'; break;
                        case 'deleted': echo 'Track deleted successfully!'; break;
                        case 'category_added': echo 'Category added successfully!'; break;
                        case 'category_deleted': echo 'Category deleted successfully!'; break;
                    }
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Tracks Management -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="section-title">Manage Tracks</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTrackModal">
                    <i class="bi bi-plus-circle"></i> Add New Track
                </button>
            </div>

            <div class="table-container mb-4">
                <table class="table table-dark table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Album Art</th>
                            <th>Track Name</th>
                            <th>Artist</th>
                            <th>Category</th>
                            <th>Play Count</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tracks as $index => $track): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td>
                                    <img src="<?= htmlspecialchars($track['album_art'] ?? 'https://picsum.photos/seed/default/50/50.jpg') ?>" 
                                         alt="Album Art" class="album-art-small">
                                </td>
                                <td><?= htmlspecialchars($track['name']) ?></td>
                                <td><?= htmlspecialchars($track['artist']) ?></td>
                                <td>
                                    <span class="category-badge">
                                        <?= htmlspecialchars($track['category_name'] ?? 'No Category') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="play-count-badge">
                                        <?= formatPlayCount($track['play_count']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($track['is_global_hits']): ?>
                                        <span class="global-hits-badge">
                                            <i class="bi bi-fire"></i> HITS
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-warning btn-sm" onclick="editTrack(<?= $track['id'] ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-danger btn-sm" onclick="deleteTrack(<?= $track['id'] ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if (empty($tracks)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-music-note" style="font-size: 3rem; color: var(--text-light);"></i>
                        <p class="text-muted mt-3">No tracks found. Add your first track!</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Category Management -->
            <div class="section-divider">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="section-title">Manage Categories</h2>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        <i class="bi bi-plus-circle"></i> Add Category
                    </button>
                </div>

                <div class="table-container">
                    <table class="table table-dark table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Category Name</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $index => $category): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= htmlspecialchars($category['name']) ?></td>
                                    <td><?= date('d M Y', strtotime($category['created_at'])) ?></td>
                                    <td>
                                        <?php if ($category['id'] > 5): ?>
                                            <button class="btn btn-danger btn-sm" onclick="deleteCategory(<?= $category['id'] ?>)">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted">Default</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <?php if (empty($categories)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-tags" style="font-size: 3rem; color: var(--text-light);"></i>
                            <p class="text-muted mt-3">No categories found.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Track Modal -->
    <div class="modal fade" id="addTrackModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Track</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="trackName" class="form-label">Track Name</label>
                            <input type="text" class="form-control" id="trackName" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="artistName" class="form-label">Artist Name</label>
                            <input type="text" class="form-control" id="artistName" name="artist" required>
                        </div>
                        <div class="mb-3">
                            <label for="category" class="form-label">Category</label>
                            <select class="form-control" id="category" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <?php if ($category['name'] !== 'Global Popular' && $category['name'] !== 'HITS'): ?>
                                        <option value="<?= $category['id'] ?>"><?= htmlspecialchars($category['name']) ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="audioUrl" class="form-label">Audio URL</label>
                            <input type="url" class="form-control" id="audioUrl" name="url" placeholder="https://example.com/audio.mp3" required>
                        </div>
                        <div class="mb-3">
                            <label for="albumArtUrl" class="form-label">Album Art URL (optional)</label>
                            <input type="url" class="form-control" id="albumArtUrl" name="album_art" placeholder="https://example.com/image.jpg">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Add Track</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Track Modal -->
    <div class="modal fade" id="editTrackModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Track</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="editTrackId">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editTrackName" class="form-label">Track Name</label>
                            <input type="text" class="form-control" id="editTrackName" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="editArtistName" class="form-label">Artist Name</label>
                            <input type="text" class="form-control" id="editArtistName" name="artist" required>
                        </div>
                        <div class="mb-3">
                            <label for="editCategory" class="form-label">Category</label>
                            <select class="form-control" id="editCategory" name="category_id" required>
                                <?php foreach ($categories as $category): ?>
                                    <?php if ($category['name'] !== 'Global Popular' && $category['name'] !== 'HITS'): ?>
                                        <option value="<?= $category['id'] ?>"><?= htmlspecialchars($category['name']) ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="editAudioUrl" class="form-label">Audio URL</label>
                            <input type="url" class="form-control" id="editAudioUrl" name="url" required>
                        </div>
                        <div class="mb-3">
                            <label for="editAlbumArtUrl" class="form-label">Album Art URL (optional)</label>
                            <input type="url" class="form-control" id="editAlbumArtUrl" name="album_art">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Update Track</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Category</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="addCategory">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="categoryName" class="form-label">Category Name</label>
                            <input type="text" class="form-control" id="categoryName" name="category_name" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Add Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function editTrack(id) {
            fetch(`api.php?action=getTrack&id=${id}`)
                .then(response => response.json())
                .then(track => {
                    document.getElementById('editTrackId').value = track.id;
                    document.getElementById('editTrackName').value = track.name;
                    document.getElementById('editArtistName').value = track.artist;
                    document.getElementById('editAudioUrl').value = track.url;
                    document.getElementById('editAlbumArtUrl').value = track.album_art || '';
                    document.getElementById('editCategory').value = track.category_id || '';
                    
                    const modal = new bootstrap.Modal(document.getElementById('editTrackModal'));
                    modal.show();
                })
                .catch(error => console.error('Error fetching track:', error));
        }

        function deleteTrack(id) {
            if (confirm('Are you sure you want to delete this track?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function deleteCategory(id) {
            if (confirm('Are you sure you want to delete this category? Tracks in this category will be set to no category.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="deleteCategory">
                    <input type="hidden" name="category_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>

<?php
function formatPlayCount($count) {
    if ($count >= 1000000000) {
        return round($count / 1000000000, 1) . 'mlyr';
    } elseif ($count >= 1000000) {
        return round($count / 1000000, 1) . 'jt';
    } elseif ($count >= 1000) {
        return round($count / 1000, 1) . 'rb';
    } else {
        return $count;
    }
}
?>