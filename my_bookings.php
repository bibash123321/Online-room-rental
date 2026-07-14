<?php
require_once 'db.php';

// Only users can view their bookings
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';

// Handle Cancellation
if (isset($_GET['cancel'])) {
    $booking_id = intval($_GET['cancel']);
    $stmt = $conn->prepare("DELETE FROM bookings WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $booking_id, $user_id);
    if ($stmt->execute()) {
        $success = "Booking successfully cancelled.";
    }
    $stmt->close();
}

// Fetch User Bookings joined with Room data
$bookings = [];
$stmt = $conn->prepare("
    SELECT b.id as booking_id, b.status, b.booking_date, r.title, r.location, r.price, r.room_type 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    WHERE b.user_id = ? 
    ORDER BY b.id DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
while($row = $res->fetch_assoc()) {
    $bookings[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Online Room Rental System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="assets/js/tailwind-config.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-gray-50 text-gray-800 min-h-screen flex flex-col">

    <header class="bg-white border-b border-gray-200 py-4">
        <div class="max-w-6xl mx-auto px-4 flex justify-between items-center gap-4 flex-wrap">
            <a href="index.php" class="font-bold text-xl text-primary md:text-2xl">Online Room Rental System</a>
            <div class="flex items-center gap-4">
                <span class="font-medium text-gray-600 hidden sm:block">User: <?= htmlspecialchars($_SESSION['name']) ?></span>
                <a href="logout.php" class="bg-red-50 text-red-600 px-4 py-2 rounded-md hover:bg-red-100 font-medium transition">Log out</a>
            </div>
        </div>
    </header>

    <div class="max-w-4xl mx-auto px-4 py-8 flex-1 w-full">
        
        <div class="flex items-center justify-between mb-8">
            <h1 class="text-3xl font-bold text-gray-900">My Bookings</h1>
            <a href="index.php" class="text-indigo-600 font-medium hover:underline">&larr; Back to Search</a>
        </div>
        
        <?php if($success): ?>
            <div class="bg-green-50 text-green-700 p-4 rounded-md font-medium border border-green-200 shadow-sm mb-6">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <?php if(empty($bookings)): ?>
            <div class="bg-white border border-gray-200 rounded-lg p-10 text-center text-gray-500 shadow-sm">
                <p class="text-lg">You haven't booked any rooms yet.</p>
                <a href="index.php" class="inline-block mt-4 bg-primary text-white font-bold py-2 px-6 rounded-md hover:bg-indigo-700">Browse Rooms</a>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach($bookings as $booking): ?>
                    <div class="bg-white border border-gray-200 rounded-lg p-6 flex flex-col md:flex-row justify-between items-center shadow-sm hover:shadow-md transition">
                        <div class="w-full md:w-auto mb-4 md:mb-0">
                            <h3 class="font-bold text-xl text-gray-900"><?= htmlspecialchars($booking['title']) ?></h3>
                            <p class="text-sm text-gray-500 mt-1">
                                <?= htmlspecialchars($booking['location']) ?> • <?= htmlspecialchars($booking['room_type']) ?> • Rs. <?= htmlspecialchars($booking['price']) ?>
                            </p>
                            <span class="inline-block mt-3 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide <?= ($booking['status'] == 'pending') ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800' ?>">
                                Status: <?= htmlspecialchars($booking['status']) ?>
                            </span>
                        </div>
                        <div class="w-full md:w-auto flex justify-end">
                            <a href="my_bookings.php?cancel=<?= $booking['booking_id'] ?>" 
                               onclick="return confirm('Are you sure you want to cancel this booking? This cannot be undone.')" 
                               class="text-red-600 border border-red-600 hover:bg-red-50 bg-white font-semibold px-6 py-2 rounded-md transition w-full md:w-auto text-center">
                               Cancel Booking
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <footer class="bg-gray-900 text-gray-300 py-6 mt-12">
        <div class="max-w-6xl mx-auto px-4 text-center text-sm">
            <p>&copy; 2026 Online Room Rental System.</p>
        </div>
    </footer>
</body>
</html>
