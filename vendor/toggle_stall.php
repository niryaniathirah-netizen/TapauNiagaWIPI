<?php
/*
 * toggle_stall.php - opens or closes this vendor's stall.
 * Incoming data: POST open (1 = open, absent = closed). vendor_id from the session.
 * Table affected: vendor (UPDATE operating_status). A closed stall's menu is hidden from students.
 * Redirect: back to dashboard.php with a message.
 */
require __DIR__ . '/../includes/vendor_guard.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = !empty($_POST['open']) ? 'open' : 'closed';
    try {
        $pdo->prepare('UPDATE vendor SET operating_status = ? WHERE vendor_id = ?')->execute([$status, $vendor_id]);
        flash('Your stall is now ' . $status . '.');
    } catch (PDOException $e) {
        error_log($e->getMessage());   // real error to the server log, short message to the vendor
        flash('Could not change the stall status. Please try again.', 'err');
    }
}
back_to_dashboard();
