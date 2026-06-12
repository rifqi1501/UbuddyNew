<?php
require_once 'config.php';
header('Content-Type: application/json');
$result = $conn->query("SELECT id, name, description, latitude, longitude FROM pickup_locations WHERE is_active = 1 ORDER BY id ASC");
$locations = $result->fetch_all(MYSQLI_ASSOC);
respond(true, 'OK', ['locations' => $locations]);
$conn->close();
?>
