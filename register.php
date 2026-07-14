<?php
require_once 'db.php';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? 'user';
    $full_name = cleanInput($_POST['full_name'] ?? '');
    $username = cleanInput($_POST['username'] ?? '');
    $email = cleanInput($_POST['email'] ?? '');
    $phone = cleanInput($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($full_name) || empty($username) || empty($email) || empty($password) || empty($phone)) {
        $error = "All fields are required.";
    } else {
        // Check if username or email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $error = "Username or Email already registered.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $insert = $conn->prepare("INSERT INTO users (full_name, username, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?, ?)");
            $insert->bind_param("ssssss", $full_name, $username, $email, $phone, $hashed, $role);
            if ($insert->execute()) {
                $success = "Registration successful! You can now log in.";
            } else {
                $error = "Registration failed!";
            }
            $insert->close();
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Online Room Rental System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="assets/js/tailwind-config.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen p-4 text-gray-800 py-12">
    <div class="w-full max-w-md bg-white border border-gray-200 rounded-lg shadow-sm p-8">
        <div class="text-center mb-8">
            <a href="index.php" class="inline-block text-2xl font-bold text-primary mb-2">Online Room Rental System</a>
            <h1 class="text-xl font-bold text-gray-900 mt-2">Create an Account</h1>
            <p class="text-gray-500 mt-1">Join us today to get started.</p>
        </div>

        <?php if($error): ?>
            <div class="bg-red-50 text-red-600 p-3 rounded-md text-sm mb-4 border border-red-200"><?= $error ?></div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="bg-green-50 text-green-600 p-3 rounded-md text-sm mb-4 border border-green-200"><?= $success ?> <a href="login.php" class="font-bold underline">Login here</a></div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-4">
            <div class="flex gap-2">
                <label class="flex-1 cursor-pointer">
                    <input type="radio" name="role" value="user" class="peer sr-only" checked>
                    <div class="text-center px-4 py-2 border border-gray-200 rounded-md text-sm text-gray-600 peer-checked:bg-primary/5 peer-checked:border-primary peer-checked:text-primary transition-colors hover:bg-gray-50">
                        User
                    </div>
                </label>
                <label class="flex-1 cursor-pointer">
                    <input type="radio" name="role" value="owner" class="peer sr-only">
                    <div class="text-center px-4 py-2 border border-gray-200 rounded-md text-sm text-gray-600 peer-checked:bg-primary/5 peer-checked:border-primary peer-checked:text-primary transition-colors hover:bg-gray-50">
                        Owner
                    </div>
                </label>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                <input type="text" name="full_name" placeholder="John Doe" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                <input type="text" name="username" placeholder="johndoe123" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                <input type="email" name="email" placeholder="john@example.com" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                <input type="tel" name="phone" placeholder="+977 98XXXXXXX" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" name="password" placeholder="••••••••" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
            </div>

            <button type="submit" class="w-full bg-primary hover:bg-indigo-700 text-white font-semibold py-2.5 rounded-md mt-4 transition-colors shadow-sm">
                Sign Up
            </button>
        </form>

        <p class="text-center text-sm text-gray-600 mt-6">
            Already have an account? 
            <a href="login.php" class="font-medium text-primary hover:underline">Log in</a>
        </p>
    </div>
</body>
</html>
