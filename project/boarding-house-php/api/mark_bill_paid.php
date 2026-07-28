<?php
require_once __DIR__ . '/../includes/session.php';
require_role('admin');

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$billId = $input['bill_id'] ?? null;

if (!$billId) {
    echo json_encode(['error' => 'Missing bill_id']);
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM bills WHERE id = ?');
$stmt->execute([$billId]);
$bill = $stmt->fetch();

if (!$bill) {
    echo json_encode(['error' => 'Bill not found']);
    exit;
}

if ($bill['status'] === 'paid') {
    echo json_encode(['message' => 'Already paid', 'next_bill_created' => false]);
    exit;
}

$pdo->prepare("UPDATE bills SET status = 'paid', paid_date = CURDATE() WHERE id = ?")->execute([$billId]);
log_audit($pdo, 'record_payment', "Marked bill #$billId as paid");

// Auto-refresh the billing cycle: create the next bill, due 30 days after this one's due date.
$nextDueDate = date('Y-m-d', strtotime($bill['due_date'] . ' +30 days'));
$nextMonthLabel = date('F Y', strtotime($nextDueDate));

$insert = $pdo->prepare("
    INSERT INTO bills (tenant_id, lease_id, billing_month, rent_amount, water_amount, electric_amount, wifi_amount, total_amount, due_date, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'unpaid')
");
$insert->execute([
    $bill['tenant_id'],
    $bill['lease_id'],
    $nextMonthLabel,
    $bill['rent_amount'],
    $bill['water_amount'],
    $bill['electric_amount'],
    $bill['wifi_amount'],
    $bill['total_amount'],
    $nextDueDate,
]);

log_audit($pdo, 'auto_generate_bill', "Generated next cycle bill for tenant #{$bill['tenant_id']}, due $nextDueDate");

echo json_encode([
    'message' => 'Paid',
    'next_bill_created' => true,
    'next_due_date' => $nextDueDate,
]);
