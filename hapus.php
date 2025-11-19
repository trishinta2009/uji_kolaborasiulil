<?php
include 'config.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = intval($_GET['id']);

$stmt = $conn->prepare("DELETE FROM nasabah WHERE id=?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    $message = "Nasabah berhasil dihapus!";
} else {
    $message = "Error: " . $stmt->error;
}
$stmt->close();

$conn->close();

header("Location: index.php?message=" . urlencode($message));
exit;
?>
