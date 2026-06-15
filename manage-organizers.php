<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once '../includes/db.php';

$stmt = $pdo->prepare("
    SELECT u.id, u.fullname, u.email, o.business_name, o.business_phone, o.bank_name,
           o.paystack_subaccount_code,
           ow.available_balance, ow.pending_balance, ow.total_earned
    FROM users u
    JOIN organizers o ON u.id = o.user_id
    LEFT JOIN organizer_wallet ow ON o.user_id = ow.organizer_id
    WHERE u.role = 'organizer'
    ORDER BY u.created_at DESC
");
$stmt->execute();
$organizers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Organizers</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .admin-container { display: flex; }
        .admin-sidebar { width: 260px; background: #1a1a2e; min-height: 100vh; }
        .admin-content { flex: 1; padding: 30px; }
        .admin-table { width: 100%; border-collapse: collapse; background: rgba(255,255,255,0.05); border-radius: 16px; overflow: hidden; }
        .admin-table th, .admin-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.1); color: white; }
        .admin-table th { background: rgba(108,99,255,0.3); }
        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-sm { padding: 6px 12px; border-radius: 8px; text-decoration: none; font-size: 12px; font-weight: 500; transition: all 0.2s ease; display: inline-block; cursor: pointer; border: none; }
        .btn-edit { background: #3b82f6; color: white; }
        .btn-edit:hover { background: #2563eb; transform: translateY(-2px); }
        .btn-sync { background: #8b5cf6; color: white; }
        .btn-sync:hover { background: #7c3aed; transform: translateY(-2px); }
        .btn-adjust { background: #f59e0b; color: white; }
        .btn-adjust:hover { background: #d97706; transform: translateY(-2px); }
        .search-box { margin-bottom: 20px; padding: 10px 16px; width: 300px; border-radius: 30px; border: none; background: rgba(255,255,255,0.1); color: white; }
        .badge { padding: 4px 8px; border-radius: 20px; font-size: 11px; }
        .badge-success { background: #2ecc71; color: #000; }
        .badge-warning { background: #f39c12; color: #000; }
        /* Toast notification */
        .toast { position: fixed; bottom: 20px; right: 20px; background: #1e1e2f; color: white; padding: 12px 20px; border-radius: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.3); display: flex; align-items: center; gap: 10px; z-index: 1000; transform: translateX(400px); transition: transform 0.3s ease; }
        .toast.show { transform: translateX(0); }
        .toast.success { border-left: 4px solid #2ecc71; }
        .toast.error { border-left: 4px solid #e74c3c; }
        .toast i { font-size: 18px; }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar"><?php include 'sidebar.php'; ?></aside>
        <main class="admin-content">
            <h1>Manage Organizers</h1>
            <div id="toast" class="toast"></div>
            <input type="text" id="searchInput" class="search-box" placeholder="Search organizers..." onkeyup="filterTable()">
            <div style="overflow-x:auto;">
                <table class="admin-table" id="organizerTable">
                    <thead>
                        <tr><th>ID</th><th>Business Name</th><th>Contact Person</th><th>Email</th><th>Bank</th><th>Subaccount</th><th>Wallet (Avail/Pend/Total)</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($organizers as $org): ?>
                        <tr>
                            <td><?= $org['id'] ?></td>
                            <td><?= htmlspecialchars($org['business_name']) ?></td>
                            <td><?= htmlspecialchars($org['fullname']) ?></td>
                            <td><?= htmlspecialchars($org['email']) ?></td>
                            <td><?= htmlspecialchars($org['bank_name']) ?></td>
                            <td class="subaccount-status" data-id="<?= $org['id'] ?>">
                                <?php if ($org['paystack_subaccount_code']): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Not set</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                GHS <?= number_format($org['available_balance'] ?? 0, 2) ?> /
                                GHS <?= number_format($org['pending_balance'] ?? 0, 2) ?> /
                                GHS <?= number_format($org['total_earned'] ?? 0, 2) ?>
                            </td>
                            <td class="action-buttons">
                                <a href="edit-organizer.php?id=<?= $org['id'] ?>" class="btn-sm btn-edit"><i class="fas fa-edit"></i> Edit</a>
                                <button class="btn-sm btn-sync sync-btn" data-id="<?= $org['id'] ?>"><i class="fas fa-sync-alt"></i> Sync</button>
                                <button onclick="adjustWallet(<?= $org['id'] ?>)" class="btn-sm btn-adjust"><i class="fas fa-coins"></i> Adjust</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        function filterTable() {
            let input = document.getElementById('searchInput');
            let filter = input.value.toLowerCase();
            let table = document.getElementById('organizerTable');
            let rows = table.getElementsByTagName('tr');
            for (let i = 1; i < rows.length; i++) {
                let cells = rows[i].getElementsByTagName('td');
                let match = false;
                for (let j = 0; j < cells.length - 1; j++) {
                    if (cells[j] && cells[j].innerText.toLowerCase().indexOf(filter) > -1) {
                        match = true;
                        break;
                    }
                }
                rows[i].style.display = match ? '' : 'none';
            }
        }

        function adjustWallet(id) {
            let amount = prompt("Enter amount to add/subtract (use negative for deduction):", "0");
            if (amount !== null && !isNaN(parseFloat(amount))) {
                window.location.href = "adjust-wallet.php?id=" + id + "&amount=" + amount;
            }
        }

        function showToast(message, isError = false) {
            const toast = document.getElementById('toast');
            toast.innerHTML = (isError ? '<i class="fas fa-exclamation-circle"></i> ' : '<i class="fas fa-check-circle"></i> ') + message;
            toast.className = 'toast ' + (isError ? 'error' : 'success') + ' show';
            setTimeout(() => {
                toast.classList.remove('show');
            }, 4000);
        }

        // AJAX Sync
        document.querySelectorAll('.sync-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                const organizerId = this.getAttribute('data-id');
                const row = this.closest('tr');
                const statusCell = row.querySelector('.subaccount-status');

                this.disabled = true;
                this.innerHTML = '<i class="fas fa-spinner fa-pulse"></i> Syncing...';

                fetch('resync-subaccount.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'id=' + organizerId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast(data.message, false);
                        // Update badge to Active
                        statusCell.innerHTML = '<span class="badge badge-success">Active</span>';
                    } else {
                        showToast(data.error || 'Sync failed', true);
                    }
                })
                .catch(error => {
                    showToast('Network error: ' + error.message, true);
                })
                .finally(() => {
                    this.disabled = false;
                    this.innerHTML = '<i class="fas fa-sync-alt"></i> Sync';
                });
            });
        });
    </script>
</body>
</html>