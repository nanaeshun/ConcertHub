<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';
initLanguage();

$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
if (!$booking_id) die(__('no_booking_ref'));

$stmt = $pdo->prepare("
    SELECT b.*, c.title AS concert_title, c.venue, c.concert_date, c.start_time,
           t.tier_name, t.price AS tier_price
    FROM bookings b
    JOIN concerts c ON b.concert_id = c.id
    JOIN ticket_tiers t ON b.tier_id = t.id
    WHERE b.id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();
if (!$booking) die(__('booking_not_found'));

$stmt = $pdo->prepare("SELECT * FROM tickets WHERE booking_id = ?");
$stmt->execute([$booking_id]);
$tickets = $stmt->fetchAll();
if (empty($tickets)) die(__('no_tickets_found'));
?>
<!DOCTYPE html>
<html lang="<?= $_SESSION['lang'] ?? 'en' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('booking_successful') ?> | ConcertHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* (keep existing styles unchanged) */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #0f0c29, #302b63); min-height: 100vh; padding: 40px 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .glass-card { background: rgba(255,255,255,0.1); backdrop-filter: blur(12px); border-radius: 32px; border: 1px solid rgba(255,255,255,0.2); padding: 30px; margin-bottom: 30px; color: white; }
        h1, h2 { margin-bottom: 20px; }
        .success-icon { text-align: center; font-size: 60px; color: #2ecc71; margin-bottom: 20px; }
        .booking-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .detail-item { background: rgba(0,0,0,0.3); border-radius: 16px; padding: 15px; }
        .ticket-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 25px; margin-top: 20px; }
        .ticket-card { background: rgba(255,255,255,0.15); border-radius: 24px; padding: 20px; text-align: center; transition: transform 0.2s; }
        .ticket-card:hover { transform: scale(1.02); }
        .qr-img { max-width: 180px; height: auto; margin: 15px auto; display: block; background: white; padding: 10px; border-radius: 16px; }
        .ticket-code { font-family: monospace; font-size: 14px; background: rgba(0,0,0,0.5); padding: 6px 12px; border-radius: 40px; display: inline-block; margin-top: 10px; }
        .btn-download { background: #6c63ff; border: none; padding: 8px 16px; border-radius: 40px; color: white; cursor: pointer; margin-top: 15px; font-size: 14px; text-decoration: none; display: inline-block; }
        .btn-email { background: #2ecc71; border: none; padding: 12px 24px; border-radius: 40px; color: white; font-weight: bold; cursor: pointer; margin-top: 20px; }
        .footer-actions { text-align: center; margin-top: 20px; }
        a { color: white; text-decoration: none; }
        hr { border-color: rgba(255,255,255,0.2); margin: 20px 0; }
    </style>
</head>
<body>
<div class="container">
    <div class="glass-card">
        <div class="success-icon"><i class="fas fa-check-circle"></i></div>
        <h1><?= __('payment_successful') ?> 🎉</h1>
        <p><?= __('booking_confirmed') ?></p>
        <hr>

        <h2><?= __('booking_summary') ?></h2>
        <div class="booking-details">
            <div class="detail-item"><strong><?= __('booking_reference') ?>:</strong><br> <?= htmlspecialchars($booking['booking_ref']) ?></div>
            <div class="detail-item"><strong><?= __('concert') ?>:</strong><br> <?= htmlspecialchars($booking['concert_title']) ?></div>
            <div class="detail-item"><strong><?= __('date') ?> & <?= __('time') ?>:</strong><br> <?= date('d M Y', strtotime($booking['concert_date'])) ?> at <?= date('h:i A', strtotime($booking['start_time'])) ?></div>
            <div class="detail-item"><strong><?= __('venue') ?>:</strong><br> <?= htmlspecialchars($booking['venue']) ?></div>
            <div class="detail-item"><strong><?= __('ticket_tier') ?>:</strong><br> <?= htmlspecialchars($booking['tier_name']) ?> (GHS <?= number_format($booking['tier_price'], 2) ?>)</div>
            <div class="detail-item"><strong><?= __('quantity') ?>:</strong><br> <?= $booking['quantity'] ?></div>
            <div class="detail-item"><strong><?= __('total_paid') ?>:</strong><br> GHS <?= number_format($booking['total_amount'], 2) ?></div>
        </div>

        <h2><?= __('your_digital_tickets') ?></h2>
        <p><i class="fas fa-mobile-alt"></i> <?= __('show_qr_at_entrance') ?></p>
        <div class="ticket-grid">
            <?php foreach ($tickets as $index => $ticket): ?>
                <div class="ticket-card">
                    <strong><?= __('ticket') ?> #<?= $index + 1 ?></strong>
                    <div><img src="<?= htmlspecialchars($ticket['qr_code_path']) ?>" alt="QR Code" class="qr-img"></div>
                    <div class="ticket-code"><?= htmlspecialchars($ticket['ticket_code']) ?></div>
                    <div><strong><?= htmlspecialchars($booking['fullname']) ?></strong></div>
                    <button class="btn-download" onclick="downloadQR('<?= $ticket['qr_code_path'] ?>', '<?= $ticket['ticket_code'] ?>')"><i class="fas fa-download"></i> <?= __('save_qr') ?></button>
                    <a href="download-pdf.php?booking_id=<?= $booking_id ?>" class="btn-download" style="display:inline-block; margin-top:10px;"><i class="fas fa-file-pdf"></i> <?= __('download_pdf') ?></a>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="footer-actions">
            <button class="btn-email" onclick="alert('<?= __('email_tickets_soon') ?> <?= htmlspecialchars($booking['user_email']) ?>')"><i class="fas fa-envelope"></i> <?= __('email_tickets') ?></button>
            <br><br>
            <a href="index.php"><i class="fas fa-home"></i> <?= __('back_to_home') ?></a>
        </div>
    </div>
</div>
<script>
function downloadQR(qrPath, ticketCode) {
    const link = document.createElement('a');
    link.href = qrPath;
    link.download = ticketCode + '.png';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>
</body>
</html>