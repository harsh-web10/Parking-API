<?php
$query = $_GET['q'] ?? '';
$url = 'https://nominatim.openstreetmap.org/search?q=' . urlencode($query) . '&format=json&limit=8&countrycodes=us';
header('Content-Type: application/json');
echo file_get_contents($url);
?>
