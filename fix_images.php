<?php
require_once 'config/database.php';

$fixes = [
    'Ambo Water' => 'https://images.unsplash.com/photo-1548839140-29a749e1cf4d?w=400&h=300&fit=crop',
    'Lasagna' => 'https://images.unsplash.com/photo-1619895092538-128341789043?w=400&h=300&fit=crop',
];

$stmt = $pdo->prepare("UPDATE menu_items SET image = ? WHERE name_en LIKE ?");
foreach ($fixes as $name => $url) {
    $stmt->execute([$url, '%' . $name . '%']);
    echo "Fixed: $name<br>";
}
echo "<br>Done!";
?>
