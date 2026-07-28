<?php
function money($n) {
    return number_format((float)$n, 2);
}

function badge($status) {
    $label = str_replace('_', ' ', $status);
    return '<span class="badge badge-' . htmlspecialchars($status) . '">' . htmlspecialchars($label) . '</span>';
}

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

// Leases ending within 30 days — used for the admin notification bell
function get_lease_notifications($pdo) {
    $stmt = $pdo->query("
        SELECT leases.id, leases.end_date, tenants.name AS tenant_name, rooms.room_number
        FROM leases
        JOIN tenants ON leases.tenant_id = tenants.id
        JOIN rooms ON leases.room_id = rooms.id
        WHERE leases.status = 'active' AND leases.end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        ORDER BY leases.end_date ASC
    ");
    return $stmt->fetchAll();
}

// Bills due within 7 days and still unpaid — used for the admin notification bell
function get_bill_notifications($pdo) {
    $stmt = $pdo->query("
        SELECT bills.id, bills.due_date, bills.total_amount, tenants.name AS tenant_name
        FROM bills
        JOIN tenants ON bills.tenant_id = tenants.id
        WHERE bills.status = 'unpaid' AND bills.due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        ORDER BY bills.due_date ASC
    ");
    return $stmt->fetchAll();
}
