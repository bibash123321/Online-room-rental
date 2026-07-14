<?php
require_once 'db.php';
// Must be an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$success = '';

// Handle Admin Room Deletion
if (isset($_GET['delete_room'])) {
    $room_id = intval($_GET['delete_room']);
    $stmt = $conn->prepare("DELETE FROM rooms WHERE id = ?");
    $stmt->bind_param("i", $room_id);
    if ($stmt->execute()) {
        $success = "Room deleted by Admin.";
    }
    $stmt->close();
}

// Fetch overview data
$rooms = [];
$res = $conn->query("
    SELECT r.id, r.title, r.location, r.price, r.room_type, u.full_name as owner_name 
    FROM rooms r 
    JOIN users u ON r.owner_id = u.id 
    ORDER BY r.id DESC
");
if ($res) {
    while($row = $res->fetch_assoc()) {
        $rooms[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Online Room Rental System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="assets/js/tailwind-config.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-gray-50 text-gray-800 min-h-screen flex flex-col">

    <header class="bg-gray-900 border-b border-gray-800 py-4 text-white">
        <div class="max-w-6xl mx-auto px-4 flex justify-between items-center flex-wrap gap-4">
            <span class="font-bold text-xl text-primary-100 uppercase tracking-widest"><i class="fa-solid fa-shield-halved mr-2"></i> Admin Panel</span>
            <div class="flex items-center gap-4">
                <span class="font-medium text-gray-300">Admin: <?= htmlspecialchars($_SESSION['name']) ?></span>
                <a href="logout.php" class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700 font-medium transition">Log out</a>
            </div>
        </div>
    </header>

    <div class="max-w-6xl mx-auto px-4 py-8 flex-1 w-full">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-3xl font-bold">Platform Overview</h2>
            <a href="index.php" class="text-indigo-600 hover:underline">View Live Website</a>
        </div>
        
        <?php if($success): ?>
            <div class="bg-green-50 text-green-700 p-4 rounded-md font-medium border border-green-200 shadow-sm mb-6">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <h3 class="font-bold text-lg text-gray-800">All Listed Rooms</h3>
            </div>
            
            <?php if(empty($rooms)): ?>
                <div class="p-8 text-center text-gray-500">No rooms have been listed on the system yet.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-100 text-gray-600 text-sm uppercase tracking-wide">
                                <th class="p-4 border-b">ID</th>
                                <th class="p-4 border-b">Owner</th>
                                <th class="p-4 border-b">Room Title</th>
                                <th class="p-4 border-b">Location</th>
                                <th class="p-4 border-b">Price</th>
                                <th class="p-4 border-b text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach($rooms as $room): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="p-4 text-gray-500">#<?= $room['id'] ?></td>
                                    <td class="p-4 font-medium text-gray-900"><?= htmlspecialchars($room['owner_name']) ?></td>
                                    <td class="p-4"><?= htmlspecialchars($room['title']) ?></td>
                                    <td class="p-4"><?= $room['location'] ?></td>
                                    <td class="p-4 font-bold text-primary">Rs. <?= $room['price'] ?></td>
                                    <td class="p-4 text-right">
                                        <a href="admin_dashboard.php?delete_room=<?= $room['id'] ?>" 
                                           onclick="return confirm('ADMIN ACTION: Force delete this room?')" 
                                           class="text-red-600 font-semibold hover:text-red-800 bg-red-50 hover:bg-red-100 px-3 py-1 rounded">
                                            Remove
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>
</body>
</html>
