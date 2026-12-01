<?php
require 'config.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $stmt = $db->prepare("DELETE FROM menu WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}
header('Location: menu.php?ok=' . urlencode('Menu dihapus.'));
exit;