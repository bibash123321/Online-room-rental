<?php
require_once 'db.php';

// Prepare query
$whereClause = "";
$bindValue = null;

if (isset($_GET['location']) && in_array($_GET['location'], ['Kathmandu', 'Pokhara', 'Butwal'])) {
    $whereClause = "WHERE location = ?";
    $bindValue = $_GET['location'];
}

$rooms = [];
if ($bindValue) {
    $stmt = $conn->prepare("SELECT * FROM rooms $whereClause ORDER BY id DESC");
    $stmt->bind_param("s", $bindValue);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $rooms[] = $row;
    }
    $stmt->close();
} else {
    $res = $conn->query("SELECT * FROM rooms ORDER BY id DESC");
    if($res) {
        while ($row = $res->fetch_assoc()) {
            $rooms[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Room Rental System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="assets/js/tailwind-config.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-gray-50 text-gray-800">

    <!-- Header / Navbar -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-50">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Branding -->
                <div class="flex items-center gap-2">
                    <a href="index.php" class="font-bold text-xl text-primary md:text-2xl">Online Room Rental System</a>
                </div>
                
                <nav class="hidden md:flex space-x-6">
                    <a href="index.php" class="text-gray-600 hover:text-primary font-medium">Home</a>
                    <a href="#rooms" class="text-gray-600 hover:text-primary font-medium">Rooms</a>
                    <?php if(isset($_SESSION['user_id']) && $_SESSION['role'] === 'user'): ?>
                        <a href="my_bookings.php" class="text-indigo-600 hover:text-indigo-800 font-bold">My Bookings</a>
                    <?php endif; ?>
                </nav>

                <div class="flex items-center space-x-3">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php if($_SESSION['role'] === 'owner'): ?>
                            <a href="dashboard.php" class="text-gray-600 font-medium hover:text-primary">Dashboard</a>
                        <?php elseif($_SESSION['role'] === 'admin'): ?>
                            <a href="admin_dashboard.php" class="text-gray-600 font-medium hover:text-primary">Admin Panel</a>
                        <?php else: ?>
                            <span class="text-gray-600 font-medium hidden sm:block">Hi, <?= htmlspecialchars($_SESSION['name']) ?></span>
                        <?php endif; ?>
                        <a href="logout.php" class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-4 py-2 rounded-md font-medium text-sm">Log out</a>
                    <?php else: ?>
                        <a href="login.php" class="text-gray-600 hover:text-primary font-medium px-3 py-2 rounded-md">Log In</a>
                        <a href="register.php" class="bg-primary hover:bg-indigo-700 text-white px-4 py-2 rounded-md font-medium">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="bg-white py-16 md:py-24 border-b border-gray-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-6">
                Find Your Perfect Living Space
            </h1>
            <p class="text-xl text-gray-600 mb-10 max-w-2xl mx-auto">
                Easily search and book rooms, flats, and apartments with transparent pricing.
            </p>

            <!-- Location Search Form -->
            <form action="index.php" method="GET" class="max-w-3xl mx-auto bg-gray-50 border border-gray-200 rounded-lg p-4 flex flex-col md:flex-row gap-4">
                <select name="location" class="flex-1 px-4 py-3 border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-primary text-gray-800 font-medium">
                    <option value="">All Locations</option>
                    <option value="Kathmandu" <?= (isset($_GET['location']) && $_GET['location']=='Kathmandu')?'selected':'' ?>>Kathmandu</option>
                    <option value="Pokhara" <?= (isset($_GET['location']) && $_GET['location']=='Pokhara')?'selected':'' ?>>Pokhara</option>
                    <option value="Butwal" <?= (isset($_GET['location']) && $_GET['location']=='Butwal')?'selected':'' ?>>Butwal</option>
                </select>
                <button type="submit" class="bg-primary hover:bg-indigo-700 text-white font-semibold px-8 py-3 rounded-md">
                    Search
                </button>
            </form>
            
            <?php if(isset($_GET['location']) && !empty($_GET['location'])): ?>
                <div class="mt-4 text-gray-500">Showing rooms in <strong><?= htmlspecialchars($_GET['location']) ?></strong>. <a href="index.php" class="text-indigo-600 underline">Clear filter</a></div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Rooms Listing -->
    <section id="rooms" class="py-16 bg-gray-50 min-h-[500px]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                
                <?php if(empty($rooms)): ?>
                    <div class="col-span-full text-center py-10 text-gray-500 text-lg border-2 border-dashed border-gray-300 rounded-xl">
                        No rooms available matching your criteria.
                    </div>
                <?php else: ?>
                    <?php foreach($rooms as $room): ?>
                        <div class="bg-white rounded-lg border border-gray-200 overflow-hidden shadow-sm hover:shadow-md transition-shadow flex flex-col">
                            <div class="h-48 bg-gray-200 relative">
                                <img src="<?= htmlspecialchars($room['image_url']) ?>" class="w-full h-full object-cover">
                                <div class="absolute top-2 right-2 bg-white/90 px-3 py-1 rounded-full text-xs font-bold text-gray-800 shadow-sm">
                                    <i class="fa-solid fa-star text-yellow-400 mr-1"></i> New
                                </div>
                            </div>
                            <div class="p-5 flex-1 flex flex-col">
                                <div class="flex justify-between items-start mb-2">
                                    <h3 class="text-lg font-bold text-gray-900"><?= htmlspecialchars($room['title']) ?></h3>
                                    <span class="text-lg font-bold text-primary">Rs. <?= $room['price'] ?></span>
                                </div>
                                <p class="text-gray-600 mb-4 text-sm font-medium"><i class="fa-solid fa-location-dot text-gray-400 mr-1"></i> <?= $room['location'] ?></p>
                                <div class="flex gap-4 text-sm text-gray-600 mb-4 pb-4 border-b border-gray-100">
                                    <span><?= $room['beds'] ?> Beds</span>
                                    <span><?= $room['baths'] ?> Baths</span>
                                    <span><?= $room['room_type'] ?></span>
                                </div>
                                
                                <div class="mt-auto pt-2">
                                    <a href="book.php?id=<?= $room['id'] ?>" class="block text-center w-full bg-indigo-50 hover:bg-primary hover:text-white text-primary font-semibold py-2 rounded-md transition-colors shadow-sm">Book This Room</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-gray-300 py-10">
        <div class="max-w-6xl mx-auto px-4 text-center text-sm">
            <p>&copy; 2026 Online Room Rental System. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
