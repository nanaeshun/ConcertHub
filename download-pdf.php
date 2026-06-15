<?php
session_start();
require_once 'includes/db.php';

$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
if (!$booking_id) die("Invalid booking");

$stmt = $pdo->prepare("
    SELECT b.*, c.title, c.concert_date, c.start_time, c.venue,
           t.tier_name, t.price as tier_price
    FROM bookings b
    JOIN concerts c ON b.concert_id = c.id
    JOIN ticket_tiers t ON b.tier_id = t.id
    WHERE b.id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();
if (!$booking) die("Booking not found");

$stmt = $pdo->prepare("SELECT * FROM tickets WHERE booking_id = ?");
$stmt->execute([$booking_id]);
$tickets = $stmt->fetchAll();

// Simple HTML output for PDF (we'll print it directly)
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="tickets_'.$booking['booking_ref'].'.pdf"');

// We'll use a simple PDF generator library or just output HTML? For now, we'll use a hack: convert HTML to PDF via browser print? Better to use dompdf.
// But to keep it simple for now, just output a printable HTML page with a "Print" button.
// Since you don't have dompdf installed yet, I'll give you a version that uses the browser's print-to-PDF.
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Tickets - <?= htmlspecialchars($booking['concert_title']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
        .ticket { border: 2px solid #6c63ff; border-radius: 16px; padding: 20px; margin-bottom: 20px; text-align: center; page-break-inside: avoid; }
        .qr { max-width: 150px; }
        .details { text-align: left; margin-top: 15px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:center; margin-bottom:20px;">
        <button onclick="window.print()">Print / Save as PDF</button>
    </div>
    <?php foreach ($tickets as $i => $t): ?>
        <div class="ticket">
            <h2><?= htmlspecialchars($booking['concert_title']) ?></h2>
            <p><?= date('d M Y', strtotime($booking['concert_date'])) ?> at <?= date('h:i A', strtotime($booking['start_time'])) ?></p>
            <p><?= htmlspecialchars($booking['venue']) ?></p>
            <p><strong><?= htmlspecialchars($booking['tier_name']) ?></strong> – Ticket #<?= $i+1 ?></p>
            <img class="qr" src="<?= $t['qr_code_path'] ?>" alt="QR">
            <div class="details">
                <p>Ticket code: <?= $t['ticket_code'] ?></p>
                <p>Attendee: <?= htmlspecialchars($t['attendee_name']) ?></p>
            </div>
        </div>
    <?php endforeach; ?>
    <p style="text-align:center">Show this PDF or the QR code at entrance</p>
</body>
</html>
<?php
exit;