<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once '../includes/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = ($id > 0);
$concert = null;
$tiers = [];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM concerts WHERE id = ?");
    $stmt->execute([$id]);
    $concert = $stmt->fetch();
    if (!$concert) {
        header('Location: manage-concerts.php');
        exit;
    }
    $stmt = $pdo->prepare("SELECT * FROM ticket_tiers WHERE concert_id = ? ORDER BY price ASC");
    $stmt->execute([$id]);
    $tiers = $stmt->fetchAll();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $genre = trim($_POST['genre']);
    $venue = trim($_POST['venue']);
    $venue_address = trim($_POST['venue_address']);
    $concert_date = $_POST['concert_date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $description = trim($_POST['description']);
    $age_restriction = $_POST['age_restriction'];
    $parking_available = isset($_POST['parking_available']) ? 1 : 0;
    $total_seats = (int)$_POST['total_seats'];
    $available_seats = $isEdit ? $concert['available_seats'] : $total_seats;
    $banner_url = trim($_POST['banner_url']);

    if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $ext = pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION);
        $filename = 'concert_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['banner_image']['tmp_name'], $uploadDir . $filename);
        $banner_url = 'uploads/' . $filename;
    }

    if (empty($title) || empty($venue) || empty($concert_date) || empty($start_time) || $total_seats <= 0) {
        $errors[] = "Please fill all required fields (Title, Venue, Date, Time, Total Seats).";
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare("UPDATE concerts SET title=?, genre=?, banner_url=?, venue=?, venue_address=?, concert_date=?, start_time=?, end_time=?, description=?, age_restriction=?, parking_available=?, total_seats=?, available_seats=? WHERE id=?");
                $stmt->execute([$title, $genre, $banner_url, $venue, $venue_address, $concert_date, $start_time, $end_time, $description, $age_restriction, $parking_available, $total_seats, $available_seats, $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO concerts (title, genre, banner_url, venue, venue_address, concert_date, start_time, end_time, description, age_restriction, parking_available, total_seats, available_seats, approval_status, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?, 'approved', 'upcoming')");
                $stmt->execute([$title, $genre, $banner_url, $venue, $venue_address, $concert_date, $start_time, $end_time, $description, $age_restriction, $parking_available, $total_seats, $total_seats]);
                $id = $pdo->lastInsertId();
            }

            // Ticket tiers (delete old if no bookings)
            $tier_names = $_POST['tier_name'] ?? [];
            $tier_prices = $_POST['tier_price'] ?? [];
            $tier_quantities = $_POST['tier_quantity'] ?? [];
            $tier_from = $_POST['tier_available_from'] ?? [];
            $tier_until = $_POST['tier_available_until'] ?? [];

            if ($isEdit) {
                $hasSold = $pdo->prepare("SELECT COUNT(*) FROM ticket_tiers WHERE concert_id = ? AND sold_quantity > 0")->execute([$id])->fetchColumn();
                if (!$hasSold) {
                    $pdo->prepare("DELETE FROM ticket_tiers WHERE concert_id = ?")->execute([$id]);
                }
            }
            for ($i = 0; $i < count($tier_names); $i++) {
                if (empty($tier_names[$i]) || $tier_prices[$i] <= 0 || $tier_quantities[$i] <= 0) continue;
                $from = !empty($tier_from[$i]) ? $tier_from[$i] : null;
                $until = !empty($tier_until[$i]) ? $tier_until[$i] : null;
                $stmt = $pdo->prepare("INSERT INTO ticket_tiers (concert_id, tier_name, price, total_quantity, sold_quantity, available_from, available_until) VALUES (?, ?, ?, ?, 0, ?, ?)");
                $stmt->execute([$id, $tier_names[$i], $tier_prices[$i], $tier_quantities[$i], $from, $until]);
            }
            $pdo->commit();
            header('Location: manage-concerts.php?success=1');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?= $isEdit ? 'Edit' : 'Add New' ?> Concert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
            min-height: 100vh;
        }
        .admin-container { display: flex; }
        .admin-sidebar { width: 260px; background: rgba(26,26,46,0.9); backdrop-filter: blur(10px); min-height: 100vh; }
        .admin-content { flex: 1; padding: 30px; }
        .glass-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(12px);
            border-radius: 32px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 30px;
            margin-bottom: 30px;
            transition: transform 0.2s ease;
        }
        .form-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 30px;
            border-bottom: 1px solid rgba(255,255,255,0.15);
            padding-bottom: 15px;
        }
        .form-header i { font-size: 32px; color: #6c63ff; }
        .form-header h2 { color: #fff; font-size: 24px; font-weight: 600; margin: 0; }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
        }
        .full-width { grid-column: span 2; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: rgba(255,255,255,0.85);
            font-size: 13px;
            letter-spacing: 0.5px;
        }
        .form-group label i { margin-right: 6px; color: #6c63ff; }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 12px 16px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 20px;
            font-size: 14px;
            color: #fff;
            transition: all 0.2s;
        }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            outline: none;
            border-color: #6c63ff;
            background: rgba(255,255,255,0.15);
        }
        .tier-entry {
            background: rgba(0,0,0,0.3);
            border-radius: 24px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .tier-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            color: #b5a9ff;
        }
        .remove-tier {
            background: rgba(231,76,60,0.2);
            border: none;
            color: #ff9e8c;
            padding: 6px 12px;
            border-radius: 40px;
            cursor: pointer;
            transition: 0.2s;
        }
        .remove-tier:hover { background: #e74c3c; color: white; }
        .btn-add-tier {
            background: rgba(108,99,255,0.2);
            border: 1px dashed #6c63ff;
            color: #b5a9ff;
            padding: 10px 20px;
            border-radius: 40px;
            cursor: pointer;
            margin-top: 10px;
            width: 100%;
            transition: 0.2s;
        }
        .btn-add-tier:hover { background: #6c63ff; color: white; }
        .btn-group {
            display: flex;
            gap: 16px;
            margin-top: 30px;
            justify-content: flex-end;
        }
        .btn-submit {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            padding: 12px 28px;
            border: none;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(46,204,113,0.4); }
        .btn-cancel {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
            color: white;
            padding: 12px 28px;
            border: none;
            border-radius: 40px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.2s;
        }
        .btn-cancel:hover { transform: translateY(-2px); }
        .alert-error {
            background: rgba(231,76,60,0.2);
            border-left: 4px solid #e74c3c;
            padding: 12px 20px;
            border-radius: 16px;
            margin-bottom: 20px;
            color: #f5b7b1;
        }
        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
            .full-width { grid-column: span 1; }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar"><?php include 'sidebar.php'; ?></aside>
        <main class="admin-content">
            <div class="glass-card">
                <div class="form-header">
                    <i class="fas fa-music"></i>
                    <h2><?= $isEdit ? 'Edit Concert' : 'Create New Concert' ?></h2>
                </div>
                <?php if (!empty($errors)): ?>
                    <?php foreach ($errors as $err): ?>
                        <div class="alert-error"><?= htmlspecialchars($err) ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-group">
                            <label><i class="fas fa-heading"></i> Concert Title *</label>
                            <input type="text" name="title" required value="<?= $isEdit ? htmlspecialchars($concert['title']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-tags"></i> Genre</label>
                            <input type="text" name="genre" value="<?= $isEdit ? htmlspecialchars($concert['genre']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-image"></i> Banner URL</label>
                            <input type="text" name="banner_url" placeholder="https://..." value="<?= $isEdit ? htmlspecialchars($concert['banner_url']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-upload"></i> Upload Banner Image</label>
                            <input type="file" name="banner_image" accept="image/*">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-map-marker-alt"></i> Venue *</label>
                            <input type="text" name="venue" required value="<?= $isEdit ? htmlspecialchars($concert['venue']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-address-card"></i> Venue Address</label>
                            <textarea name="venue_address" rows="2"><?= $isEdit ? htmlspecialchars($concert['venue_address']) : '' ?></textarea>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Concert Date *</label>
                            <input type="date" name="concert_date" required value="<?= $isEdit ? $concert['concert_date'] : '' ?>">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> Start Time *</label>
                            <input type="time" name="start_time" required value="<?= $isEdit ? $concert['start_time'] : '' ?>">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> End Time</label>
                            <input type="time" name="end_time" value="<?= $isEdit ? $concert['end_time'] : '' ?>">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-chair"></i> Total Seats *</label>
                            <input type="number" name="total_seats" required min="1" value="<?= $isEdit ? $concert['total_seats'] : '' ?>">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-id-card"></i> Age Restriction</label>
                            <select name="age_restriction">
                                <option value="ALL" <?= $isEdit && $concert['age_restriction'] == 'ALL' ? 'selected' : '' ?>>All ages</option>
                                <option value="18+" <?= $isEdit && $concert['age_restriction'] == '18+' ? 'selected' : '' ?>>18+</option>
                                <option value="21+" <?= $isEdit && $concert['age_restriction'] == '21+' ? 'selected' : '' ?>>21+</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-car"></i> Parking Available</label>
                            <select name="parking_available">
                                <option value="0" <?= $isEdit && !$concert['parking_available'] ? 'selected' : '' ?>>No</option>
                                <option value="1" <?= $isEdit && $concert['parking_available'] ? 'selected' : '' ?>>Yes</option>
                            </select>
                        </div>
                        <div class="form-group full-width">
                            <label><i class="fas fa-align-left"></i> Description</label>
                            <textarea name="description" rows="4"><?= $isEdit ? htmlspecialchars($concert['description']) : '' ?></textarea>
                        </div>
                    </div>

                    <div style="margin-top: 30px;">
                        <h3 style="color: #fff; margin-bottom: 20px;"><i class="fas fa-ticket-alt"></i> Ticket Tiers</h3>
                        <div id="tiers-container">
                            <?php if ($isEdit && !empty($tiers)): ?>
                                <?php foreach ($tiers as $tier): ?>
                                    <div class="tier-entry">
                                        <div class="tier-header">
                                            <span><i class="fas fa-layer-group"></i> Tier</span>
                                            <button type="button" class="remove-tier"><i class="fas fa-trash-alt"></i> Remove</button>
                                        </div>
                                        <div class="form-grid" style="gap: 16px;">
                                            <input type="text" name="tier_name[]" placeholder="Tier Name (e.g., VIP)" value="<?= htmlspecialchars($tier['tier_name']) ?>" required>
                                            <input type="number" step="0.01" name="tier_price[]" placeholder="Price (GHS)" value="<?= $tier['price'] ?>" required>
                                            <input type="number" name="tier_quantity[]" placeholder="Quantity" value="<?= $tier['total_quantity'] ?>" required>
                                            <input type="date" name="tier_available_from[]" value="<?= $tier['available_from'] ?>">
                                            <input type="date" name="tier_available_until[]" value="<?= $tier['available_until'] ?>">
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="tier-entry">
                                    <div class="tier-header">
                                        <span><i class="fas fa-layer-group"></i> Tier 1</span>
                                        <button type="button" class="remove-tier"><i class="fas fa-trash-alt"></i> Remove</button>
                                    </div>
                                    <div class="form-grid" style="gap: 16px;">
                                        <input type="text" name="tier_name[]" placeholder="Tier Name (e.g., Regular)" required>
                                        <input type="number" step="0.01" name="tier_price[]" placeholder="Price (GHS)" required>
                                        <input type="number" name="tier_quantity[]" placeholder="Quantity" required>
                                        <input type="date" name="tier_available_from[]" placeholder="Available from">
                                        <input type="date" name="tier_available_until[]" placeholder="Available until">
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <button type="button" id="add-tier" class="btn-add-tier"><i class="fas fa-plus-circle"></i> Add Another Tier</button>
                    </div>

                    <div class="btn-group">
                        <a href="manage-concerts.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                        <button type="submit" class="btn-submit"><i class="fas fa-save"></i> <?= $isEdit ? 'Update Concert' : 'Create Concert' ?></button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        function attachRemoveEvents() {
            document.querySelectorAll('.remove-tier').forEach(btn => {
                btn.removeEventListener('click', removeHandler);
                btn.addEventListener('click', removeHandler);
            });
        }
        function removeHandler(e) {
            e.target.closest('.tier-entry').remove();
        }
        document.getElementById('add-tier').addEventListener('click', function() {
            const container = document.getElementById('tiers-container');
            const tierCount = container.children.length + 1;
            const newDiv = document.createElement('div');
            newDiv.className = 'tier-entry';
            newDiv.innerHTML = `
                <div class="tier-header">
                    <span><i class="fas fa-layer-group"></i> Tier ${tierCount}</span>
                    <button type="button" class="remove-tier"><i class="fas fa-trash-alt"></i> Remove</button>
                </div>
                <div class="form-grid" style="gap: 16px;">
                    <input type="text" name="tier_name[]" placeholder="Tier Name (e.g., Regular)" required>
                    <input type="number" step="0.01" name="tier_price[]" placeholder="Price (GHS)" required>
                    <input type="number" name="tier_quantity[]" placeholder="Quantity" required>
                    <input type="date" name="tier_available_from[]" placeholder="Available from">
                    <input type="date" name="tier_available_until[]" placeholder="Available until">
                </div>
            `;
            container.appendChild(newDiv);
            attachRemoveEvents();
        });
        attachRemoveEvents();
    </script>
</body>
</html>