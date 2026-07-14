<?php
require_once 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle Booking Status Updates
if (isset($_GET['approve'])) {
    $b_id = intval($_GET['approve']);
    $conn->query("UPDATE bookings b JOIN rooms r ON b.room_id = r.id SET b.status = 'approved' WHERE b.id = $b_id AND r.owner_id = $user_id");
    header("Location: dashboard.php");
    exit();
}
if (isset($_GET['reject'])) {
    $b_id = intval($_GET['reject']);
    $conn->query("UPDATE bookings b JOIN rooms r ON b.room_id = r.id SET b.status = 'rejected' WHERE b.id = $b_id AND r.owner_id = $user_id");
    header("Location: dashboard.php");
    exit();
}

// Handle Room Delete
if (isset($_GET['delete'])) {
    $room_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM rooms WHERE id = ? AND owner_id = ?");
    $stmt->bind_param("ii", $room_id, $user_id);
    if ($stmt->execute()) {
        $success = "Room deleted successfully.";
    }
    $stmt->close();
}

// Handle Add Room
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = cleanInput($_POST['title']);
    $location = cleanInput($_POST['location']);
    $price = floatval($_POST['price']);
    $type = cleanInput($_POST['room_type']);
    $beds = intval($_POST['beds']);
    $baths = intval($_POST['baths']);
    
    if (!empty($title) && !empty($location) && !empty($price)) {
        $stmt = $conn->prepare("INSERT INTO rooms (owner_id, title, location, price, room_type, beds, baths) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issdsii", $user_id, $title, $location, $price, $type, $beds, $baths);
        if ($stmt->execute()) {
            $success = "Room added successfully.";
        } else {
            $error = "Error adding room.";
        }
        $stmt->close();
    }
}

// Fetch owner's rooms
$rooms = [];
$res = $conn->query("SELECT * FROM rooms WHERE owner_id = $user_id ORDER BY id DESC");
if ($res) {
    while($row = $res->fetch_assoc()) {
        $rooms[] = $row;
    }
}

// Fetch applicants who booked this owner's rooms
$applicants = [];
$stmt = $conn->prepare("
    SELECT b.id as booking_id, b.status, b.booking_date, 
           r.title as room_title, 
           u.full_name as user_name, u.phone as user_phone, u.email as user_email 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    JOIN users u ON b.user_id = u.id 
    WHERE r.owner_id = ? 
    ORDER BY b.id DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res2 = $stmt->get_result();
while($row = $res2->fetch_assoc()) {
    $applicants[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Owner Dashboard - Online Room Rental System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="assets/js/tailwind-config.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-gray-50 text-gray-800">

    <header class="bg-white border-b border-gray-200 py-4">
        <div class="max-w-6xl mx-auto px-4 flex justify-between items-center flex-wrap gap-4">
            <a href="index.php" class="font-bold text-xl text-primary md:text-2xl">Online Room Rental System</a>
            <div class="flex items-center gap-4">
                <span class="font-medium text-gray-600">Owner: <?= htmlspecialchars($_SESSION['name']) ?></span>
                <a href="logout.php" class="bg-red-50 text-red-600 px-4 py-2 rounded-md hover:bg-red-100 font-medium">Log out</a>
            </div>
        </div>
    </header>

    <div class="max-w-6xl mx-auto px-4 py-8 grid grid-cols-1 md:grid-cols-3 gap-8">
        
        <!-- Add Room Form -->
        <div class="md:col-span-1 bg-white p-6 border border-gray-200 rounded-lg shadow-sm h-fit">
            <h2 class="text-xl font-bold mb-4 border-b pb-2">Add New Room</h2>
            <?php if($success): ?><div class="text-green-600 mb-4 bg-green-50 p-2 rounded"><?= $success ?></div><?php endif; ?>
            <?php if($error): ?><div class="text-red-600 mb-4 bg-red-50 p-2 rounded"><?= $error ?></div><?php endif; ?>
            
            <form action="" method="POST" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Title</label>
                    <input type="text" name="title" required class="w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-1 focus:ring-primary">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Location</label>
                    <select name="location" class="w-full px-3 py-2 border rounded-md bg-white focus:outline-none focus:ring-1 focus:ring-primary">
                        <option value="Kathmandu">Kathmandu</option>
                        <option value="Pokhara">Pokhara</option>
                        <option value="Butwal">Butwal</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Price (Rs/month)</label>
                    <input type="number" name="price" required class="w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-1 focus:ring-primary">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Type</label>
                    <select name="room_type" class="w-full px-3 py-2 border rounded-md bg-white focus:outline-none focus:ring-1 focus:ring-primary">
                        <option value="Single Room">Single Room</option>
                        <option value="Flat / Apartment">Flat / Apartment</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Beds</label>
                        <input type="number" name="beds" value="1" class="w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-1 focus:ring-primary">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Baths</label>
                        <input type="number" name="baths" value="1" class="w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-1 focus:ring-primary">
                    </div>
                </div>
                <button type="submit" class="w-full bg-primary text-white py-2 rounded-md font-semibold hover:bg-indigo-700 transition">Post Room</button>
            </form>
        </div>

        <div class="md:col-span-2 space-y-8">
            <!-- Applicant Booking Requests -->
            <div>
                <h2 class="text-xl font-bold mb-4 flex items-center gap-2"><i class="fa-solid fa-bell text-yellow-500"></i> Applicant Booking Requests</h2>
                <?php if(empty($applicants)): ?>
                    <div class="bg-white border border-gray-200 rounded-lg p-8 text-center text-gray-500 shadow-sm">No users have booked your rooms yet.</div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach($applicants as $app): ?>
                            <div class="bg-white border border-gray-200 rounded-lg p-5 shadow-sm hover:shadow-md transition flex flex-col md:flex-row justify-between md:items-center">
                                <div class="mb-4 md:mb-0">
                                    <h3 class="font-bold text-lg text-primary"><?= htmlspecialchars($app['room_title']) ?></h3>
                                    <p class="text-gray-900 font-medium mt-1">Applicant: <?= htmlspecialchars($app['user_name']) ?></p>
                                    <div class="text-sm text-gray-500 mt-1 flex flex-col gap-1">
                                        <span><i class="fa-solid fa-phone mr-1"></i><?= htmlspecialchars($app['user_phone']) ?></span>
                                        <span><i class="fa-solid fa-envelope mr-1"></i><?= htmlspecialchars($app['user_email']) ?></span>
                                    </div>
                                    <span class="inline-block mt-3 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide <?= ($app['status'] == 'pending') ? 'bg-yellow-100 text-yellow-800' : (($app['status'] == 'approved') ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') ?>">
                                        Status: <?= htmlspecialchars($app['status']) ?>
                                    </span>
                                </div>
                                
                                <div class="flex flex-col gap-2 min-w-[120px]">
                                    <?php if($app['status'] == 'pending'): ?>
                                        <a href="dashboard.php?approve=<?= $app['booking_id'] ?>" class="text-center bg-green-500 text-white font-semibold px-4 py-2 rounded-md hover:bg-green-600 transition text-sm">Approve</a>
                                        <a href="dashboard.php?reject=<?= $app['booking_id'] ?>" onclick="return confirm('Reject this applicant?')" class="text-center bg-red-500 text-white font-semibold px-4 py-2 rounded-md hover:bg-red-600 transition text-sm">Reject</a>
                                    <?php else: ?>
                                        <span class="text-center text-gray-400 text-sm font-medium p-2 border border-gray-200 rounded-md bg-gray-50">Action taken</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- My Rooms -->
            <div>
                <h2 class="text-xl font-bold mb-4">My Listed Rooms</h2>
                <?php if(empty($rooms)): ?>
                    <div class="bg-white border border-gray-200 rounded-lg p-8 text-center text-gray-500 shadow-sm">You haven't added any rooms yet.</div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach($rooms as $room): ?>
                            <div class="bg-white border rounded-lg p-5 flex justify-between items-center shadow-sm">
                                <div>
                                    <h3 class="font-bold text-lg"><?= htmlspecialchars($room['title']) ?></h3>
                                    <p class="text-sm text-gray-500 mt-1"><?= $room['location'] ?> • <?= $room['room_type'] ?> • Rs. <?= $room['price'] ?></p>
                                </div>
                                <a href="dashboard.php?delete=<?= $room['id'] ?>" onclick="return confirm('Delete this room completely?')" class="text-red-500 hover:text-red-700 font-semibold px-4 py-2 bg-red-50 rounded-md hover:bg-red-100 transition">Delete</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
        </div>

    </div>

</body>
</html>
