<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once '../includes/db.php';

$message = '';
$error = '';
$ticket = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ticket_code'])) {
    $ticket_code = trim($_POST['ticket_code']);
    $stmt = $pdo->prepare("SELECT t.*, b.booking_ref, b.concert_id, c.title as concert_title, b.fullname as attendee_name 
                           FROM tickets t 
                           JOIN bookings b ON t.booking_id = b.id 
                           JOIN concerts c ON b.concert_id = c.id 
                           WHERE t.ticket_code = ?");
    $stmt->execute([$ticket_code]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        $error = "Invalid ticket code.";
    } elseif ($ticket['is_used']) {
        $error = "Ticket already used on " . htmlspecialchars($ticket['used_at']);
    } else {
        $stmt = $pdo->prepare("UPDATE tickets SET is_used = 1, used_at = NOW() WHERE id = ?");
        $stmt->execute([$ticket['id']]);
        $message = "Successfully checked in: " . htmlspecialchars($ticket['attendee_name']) . " for " . htmlspecialchars($ticket['concert_title']);
        $ticket = null;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Check-in Scanner - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        #scanner-container { width: 100%; max-width: 500px; margin: 20px auto; }
        video { width: 100%; border-radius: 16px; border: 2px solid #6c63ff; }
        .scan-result { margin-top: 20px; }
        .alert { padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; }
        .alert.success { background: rgba(46,204,113,0.2); border-left: 4px solid #2ecc71; color: #a9dfbf; }
        .alert.error { background: rgba(231,76,60,0.2); border-left: 4px solid #e74c3c; color: #f5b7b1; }
        .alert.info { background: rgba(52,152,219,0.2); border-left: 4px solid #3498db; color: #aed6f1; }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar"><?php include 'sidebar.php'; ?></aside>
        <main class="admin-content">
            <h1>Check-in Scanner</h1>
            <?php if ($message): ?><div class="alert success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            
            <div class="glass-card" style="padding: 20px;">
                <h3><i class="fas fa-qrcode"></i> Scan QR Code</h3>
                <div id="scanner-container">
                    <video id="preview" style="width:100%"></video>
                </div>
                <div class="scan-result" id="scan-result"></div>
                
                <hr style="margin: 20px 0;">
                <h3><i class="fas fa-keyboard"></i> Or Enter Ticket Code Manually</h3>
                <form method="POST" style="display: flex; gap: 10px;">
                    <input type="text" name="ticket_code" placeholder="Enter ticket code" required style="flex:1">
                    <button type="submit" class="btn btn-primary">Check-in</button>
                </form>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/@ericblade/quagga2@1.8.2/dist/quagga.min.js"></script>
    <script>
        if (document.getElementById('preview')) {
            Quagga.init({
                inputStream: {
                    name: "Live",
                    type: "LiveStream",
                    target: document.querySelector('#preview'),
                    constraints: { facingMode: "environment" }
                },
                decoder: { readers: ["qr_code_reader"] }
            }, function(err) {
                if (err) { console.error(err); return; }
                Quagga.start();
            });
            Quagga.onDetected(function(data) {
                const code = data.codeResult.code;
                document.getElementById('scan-result').innerHTML = '<div class="alert info">Scanned: ' + code + '</div>';
                const form = document.createElement('form');
                form.method = 'POST';
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ticket_code';
                input.value = code;
                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            });
        }
    </script>
</body>
</html>