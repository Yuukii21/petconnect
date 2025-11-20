<?php
include 'db_connect.php';

$admin_username = "PetConnect";
$admin_email = "petconnect.official2025@gmail.com";
$admin_password = password_hash("Admin123!", PASSWORD_DEFAULT);

// First, check if admins table has user_id column, if not add it
$check_column = $conn->query("SHOW COLUMNS FROM admins LIKE 'user_id'");
if ($check_column->num_rows == 0) {
    $conn->query("ALTER TABLE admins ADD COLUMN user_id INT, ADD FOREIGN KEY (user_id) REFERENCES users(userID)");
    echo "Added user_id column to admins table<br>";
}

// Create admin in users table first (without verified column)
$stmt_user = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
$stmt_user->bind_param("sss", $admin_username, $admin_email, $admin_password);

if ($stmt_user->execute()) {
    $user_id = $conn->insert_id;
    echo "Created user account with ID: $user_id<br>";
    
    // Then create admin in admins table
    $stmt_admin = $conn->prepare("INSERT INTO admins (username, email, password, is_super_admin, user_id) VALUES (?, ?, ?, ?, ?)");
    $stmt_admin->bind_param("sssii", $admin_username, $admin_email, $admin_password, $is_super_admin, $user_id);
    $is_super_admin = 1;
    
    if ($stmt_admin->execute()) {
        echo "Admin account created successfully in both tables!<br>";
        echo "Username: PetConnect<br>";
        echo "Password: Admin123!<br>";
        echo "You can now log in using these credentials.";
    } else {
        echo "Error creating admin account: " . $stmt_admin->error;
    }
    $stmt_admin->close();
} else {
    echo "Error creating user account: " . $stmt_user->error;
}

$stmt_user->close();
$conn->close();
?>