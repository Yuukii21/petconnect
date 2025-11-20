<?php
session_start();
include 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['userID']) && !isset($_SESSION['adminID'])) {
    header("Location: login.php");
    exit();
}

$is_admin = isset($_SESSION['adminID']);
$current_id = $is_admin ? $_SESSION['adminID'] : $_SESSION['userID'];
$username = $_SESSION['username'];
$target_user_id = $is_admin ? ($_GET['user_id'] ?? null) : $current_id;

// --- Database Setup Check ---
// Check if required columns exist
$check_column = $conn->query("SHOW COLUMNS FROM admin_messages LIKE 'is_read'");
if ($check_column->num_rows == 0) {
    $conn->query("ALTER TABLE admin_messages ADD COLUMN is_read BOOLEAN DEFAULT FALSE");
}
$check_admin_id_column = $conn->query("SHOW COLUMNS FROM admin_messages LIKE 'admin_id'");
if ($check_admin_id_column->num_rows == 0) {
    $conn->query("ALTER TABLE admin_messages ADD COLUMN admin_id INT NULL");
}
// Check if is_unsent column exists
$check_unsent_column = $conn->query("SHOW COLUMNS FROM admin_messages LIKE 'is_unsent'");
if ($check_unsent_column->num_rows == 0) {
    $conn->query("ALTER TABLE admin_messages ADD COLUMN is_unsent BOOLEAN DEFAULT FALSE");
}
// Check if unsent_by column exists
$check_unsent_by_column = $conn->query("SHOW COLUMNS FROM admin_messages LIKE 'unsent_by'");
if ($check_unsent_by_column->num_rows == 0) {
    $conn->query("ALTER TABLE admin_messages ADD COLUMN unsent_by VARCHAR(255) NULL");
}

// --- Handle Search ---
$search_term = '';
$search_error = '';
$users = [];
$is_searching = false;

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_term = trim($_GET['search']);
    $is_searching = true;
    
    if ($is_admin) {
        // Search for users who have ANY messages (sent or received) matching the search term
        $stmt = $conn->prepare("
            SELECT DISTINCT am.user_id, am.username 
            FROM admin_messages am
            WHERE am.username LIKE ? OR am.message_text LIKE ?
            GROUP BY am.user_id, am.username
            ORDER BY MAX(am.created_at) DESC
        ");
        $search_param = "%" . $search_term . "%";
        $stmt->bind_param("ss", $search_param, $search_param);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $users = $result->fetch_all(MYSQLI_ASSOC);
        } else {
            $search_error = "No users found matching '" . htmlspecialchars($search_term) . "'";
            $users = [];
        }
        $stmt->close();
    }
} else {
    // Only get all conversations when NOT searching
    if ($is_admin) {
        $stmt = $conn->prepare("
            SELECT DISTINCT user_id, username 
            FROM admin_messages 
            WHERE is_from_admin = 0 
            ORDER BY created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $users = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

// --- Handle Unsend Messages ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_message'])) {
    $message_id = $_POST['message_id'];

    // 1. Fetch message details for security check
    $stmt = $conn->prepare("SELECT * FROM admin_messages WHERE id = ?");
    $stmt->bind_param("i", $message_id);
    $stmt->execute();
    $message_row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($message_row) {
        $is_sender_admin = $message_row['is_from_admin'];
        $sender_id = $is_sender_admin ? $message_row['admin_id'] : $message_row['user_id'];
        
        $can_unsend = false;

        // Check if the current user/admin is the original sender
        if ($is_admin && $is_sender_admin && $current_id == $sender_id) {
            $can_unsend = true; // Admin unsending own admin message
        } elseif (!$is_admin && !$is_sender_admin && $current_id == $sender_id) {
            $can_unsend = true; // User unsending own user message
        }

        if ($can_unsend) {
            // Determine the unsent text based on who is unsending and the perspective
            if ($is_admin) {
                $unsent_text = "You unsent a message";
            } else {
                $unsent_text = "You unsent a message";
            }
            $unsent_by = $is_admin ? "admin" : "user";
            
            $stmt = $conn->prepare("UPDATE admin_messages SET 
                                    message_text = ?, 
                                    image_path = NULL, 
                                    is_unsent = TRUE, 
                                    unsent_by = ? 
                                    WHERE id = ?");
            $stmt->bind_param("ssi", $unsent_text, $unsent_by, $message_id);
            
            if ($stmt->execute()) {
                // Delete associated image file if it exists
                if ($message_row['image_path']) {
                    $file_path = 'uploads/' . $message_row['image_path']; 
                    if (file_exists($file_path)) {
                        unlink($file_path);
                    }
                }
                $_SESSION['unsent_success'] = true;
            } else {
                error_log("Failed to unsend message: " . $stmt->error);
                $_SESSION['unsent_error'] = "Failed to unsend message";
            }
            $stmt->close();
        } else {
            error_log("Security violation: User/Admin tried to unsend a message they did not send.");
            $_SESSION['unsent_error'] = "You can only unsend your own messages";
        }
    }

    // Redirect to the correct chat thread
    $redirect_url = "admin_messages.php";
    if ($is_admin && $target_user_id) {
        $redirect_url .= "?user_id=" . $target_user_id;
    }
    if (!empty($search_term)) {
        $redirect_url .= "&search=" . urlencode($search_term);
    }
    header("Location: " . $redirect_url);
    exit();
}

// --- Handle Sending Messages ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $message_text = trim($_POST['message_text'] ?? '');
    $target_user_id_post = $_POST['target_user_id'] ?? $current_id; 
    
    // Handle image upload
    $image_path = null;
    if (isset($_FILES['message_image']) && $_FILES['message_image']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/messages/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        // Sanitize filename
        $file_info = pathinfo($_FILES['message_image']['name']);
        $extension = $file_info['extension'];
        $safe_name = preg_replace("/[^a-zA-Z0-9-.]/", "", $file_info['filename']);
        $image_name = uniqid() . '-' . $safe_name . '.' . $extension;
        $target_file = $target_dir . $image_name;
        
        if (move_uploaded_file($_FILES["message_image"]["tmp_name"], $target_file)) {
            $image_path = 'messages/' . $image_name;
        }
    }
    
    if (!empty($message_text) || !is_null($image_path)) {
        if ($is_admin) {
            // Admin sending to user
            $stmt = $conn->prepare("INSERT INTO admin_messages (user_id, username, message_text, image_path, is_from_admin, admin_id) VALUES (?, ?, ?, ?, 1, ?)");
            $stmt->bind_param("isssi", $target_user_id_post, $username, $message_text, $image_path, $current_id);
        } else {
            // User sending to admin
            $stmt = $conn->prepare("INSERT INTO admin_messages (user_id, username, message_text, image_path, is_from_admin) VALUES (?, ?, ?, ?, 0)");
            $stmt->bind_param("isss", $current_id, $username, $message_text, $image_path);
        }
        
        $stmt->execute();
        $stmt->close();
    }
    
    // Refresh to show new message
    $redirect_url = "admin_messages.php";
    if ($is_admin && $target_user_id_post) {
        $redirect_url .= "?user_id=" . $target_user_id_post;
    }
    if (!empty($search_term)) {
        $redirect_url .= "&search=" . urlencode($search_term);
    }
    header("Location: " . $redirect_url);
    exit();
}

// --- Admin: Get Target User Info for Header ---
// Initialize target_username to avoid undefined variable warnings
$target_username = 'Select a User'; // Default value

if ($is_admin && $target_user_id) {
    $stmt = $conn->prepare("SELECT username FROM users WHERE userID = ?");
    $stmt->bind_param("i", $target_user_id);
    $stmt->execute();
    $target_user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $target_username = $target_user['username'] ?? 'Unknown User';
} elseif (!$is_admin) {
    $target_username = 'PetConnect Admin';
}

// Ensure target_user_id is set for the message area logic
if (!$is_admin && empty($target_user_id)) {
    // Should not happen for a logged-in user, but as a fallback
    $target_user_id = $current_id;
}

// --- Get conversations for admin sidebar ---
if ($is_admin) {
    if (empty($users) && empty($search_term)) {
        // Get all users who have messaged admin (only when not searching and no search results)
        $stmt = $conn->prepare("
            SELECT DISTINCT user_id, username 
            FROM admin_messages 
            WHERE is_from_admin = 0 
            ORDER BY created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $users = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
    
    if (empty($target_user_id) && !empty($users)) {
        $target_user_id = $users[0]['user_id'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_admin ? 'Admin Chat' : 'Chat with Admin'; ?> - PetConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        
        .message-container {
            max-height: calc(80vh - 120px);
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            padding: 1rem;
        }
        .user-message {
            background: #4F46E5;
            color: white;
            margin-left: auto;
            border-radius: 1rem 1rem 0.25rem 1rem;
        }
        .admin-message {
            background: #E5E7EB;
            color: #1F2937;
            border-radius: 1rem 1rem 1rem 0.25rem;
        }
        .unsent-message {
            background: #9CA3AF !important;
            color: #6B7280 !important;
            font-style: italic;
        }
        .conversation-item:hover {
            background: #F3F4F6;
        }
        .active-conversation {
            background: #4F46E5;
            color: white;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
        }
        .conversation-item.active-conversation:hover {
            background: #4338CA;
        }
        .sidebar {
            background: white;
            border-right: 1px solid #E5E7EB;
        }
        .chat-header {
            background: white;
            border-bottom: 1px solid #E5E7EB;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .message-input-area {
            background: white;
            padding: 1rem;
            border-top: 1px solid #E5E7EB;
            position: relative;
        }
        .image-preview-container {
            position: absolute;
            bottom: 6rem;
            left: 1rem;
            background: white;
            border: 1px solid #D1D5DB;
            border-radius: 0.5rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            transition: all 0.3s ease-out;
            max-width: 150px;
            max-height: 150px;
        }
        /* Custom scrollbar */
        .message-container::-webkit-scrollbar { width: 8px; }
        .message-container::-webkit-scrollbar-track { background: #F3F4F6; }
        .message-container::-webkit-scrollbar-thumb { background: #9CA3AF; border-radius: 4px; }
        .message-container::-webkit-scrollbar-thumb:hover { background: #6B7280; }

        /* Dropdown menu */
        .dropdown-menu {
            position: absolute;
            z-index: 20;
            top: 100%;
            right: 0;
            min-width: 120px;
        }

        /* Message wrapper and dropdown positioning - EXACTLY LIKE YOUR REFERENCE */
        .message-wrapper {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1rem;
            position: relative;
        }
        .message-wrapper.own-message {
            justify-content: flex-end;
        }
        .message-wrapper.other-message {
            justify-content: flex-start;
        }
        .dropdown-container {
            position: relative;
            align-self: center;
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        .message-wrapper:hover .dropdown-container {
            opacity: 1;
        }
        .message-bubble {
            max-width: 65%;
            position: relative;
        }
        .user-message {
            background: #4F46E5;
            color: white;
            border-radius: 1rem 1rem 0.25rem 1rem;
            margin-left: 8px; /* Space for the 3-dot menu */
        }
        .admin-message {
            background: #E5E7EB;
            color: #1F2937;
            border-radius: 1rem 1rem 1rem 0.25rem;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <nav class="bg-white shadow-md p-4 sticky top-0 z-50">
        <div class="container mx-auto flex justify-between items-center">
            <a href="myaccount.php" class="flex items-center space-x-2 text-indigo-600 hover:text-indigo-800 font-medium">
                <i class="fas fa-arrow-left"></i>
                <span>Go Back</span>
            </a>
            <h1 class="text-xl font-bold text-gray-800 hidden sm:block">
                <?php echo $is_admin ? 'Admin Message Center' : 'PetConnect Support Chat'; ?>
            </h1>
            <div class="flex items-center space-x-2">
                <span class="text-gray-700 font-semibold"><?php echo htmlspecialchars($username); ?></span>
                <div class="w-8 h-8 rounded-full bg-indigo-500 flex items-center justify-center text-white text-lg">
                    <?php echo strtoupper(substr($username, 0, 1)); ?>
                </div>
            </div>
        </div>
    </nav>

    <main class="container mx-auto p-4 md:p-6">
        <div class="flex flex-col md:flex-row gap-0 bg-white rounded-xl shadow-2xl overflow-hidden" style="height: 85vh; max-height: 900px;">
            
            <?php if ($is_admin): ?>
            <!-- Admin Sidebar - Conversations List -->
            <div class="w-full md:w-1/3 sidebar flex flex-col">
                <!-- Sidebar Header -->
                <div class="p-4 border-b border-gray-200">
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">Conversations</h2>
                    <form method="GET" class="relative">
                        <input type="search" 
                               name="search" 
                               placeholder="Search users..." 
                               value="<?php echo htmlspecialchars($search_term); ?>"
                               class="w-full pl-10 pr-4 py-2 bg-gray-100 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        <?php if ($target_user_id): ?>
                            <input type="hidden" name="user_id" value="<?php echo $target_user_id; ?>">
                        <?php endif; ?>
                    </form>
                    
                    <!-- Back to all conversations button (shown only when searching) -->
                    <?php if ($is_searching && !empty($search_term)): ?>
                    <div class="mt-3">
                        <a href="admin_messages.php<?php echo $target_user_id ? '?user_id=' . $target_user_id : ''; ?>" 
                           class="inline-flex items-center text-sm text-indigo-600 hover:text-indigo-800 font-medium transition duration-150">
                            <i class="fas fa-arrow-left mr-2 text-xs"></i>
                            Back to all conversations
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Conversations List -->
                <div class="flex-1 overflow-y-auto">
                    <?php if (!empty($search_error)): ?>
                    <!-- Search Error Message -->
                    <div class="p-8 text-center text-gray-500">
                        <i class="fas fa-user-slash text-4xl mb-4 text-gray-300"></i>
                        <p class="text-sm"><?php echo $search_error; ?></p>
                        <a href="admin_messages.php" class="text-xs text-indigo-500 hover:text-indigo-700 mt-2 inline-block">
                            Clear search and show all conversations
                        </a>
                    </div>
                    <?php elseif (!empty($users)): ?>
                        <?php foreach ($users as $user): 
                            // Get last message and time only if user has messages
                            $last_msg = null;
                            $unread_count = 0;
                            
                            $stmt = $conn->prepare("
                                SELECT message_text, created_at, is_from_admin, image_path, is_unsent
                                FROM admin_messages 
                                WHERE user_id = ? 
                                ORDER BY created_at DESC LIMIT 1
                            ");
                            $stmt->bind_param("i", $user['user_id']);
                            $stmt->execute();
                            $last_msg_result = $stmt->get_result();
                            if ($last_msg_result->num_rows > 0) {
                                $last_msg = $last_msg_result->fetch_assoc();
                            }
                            $stmt->close();

                            // Get unread count
                            $stmt = $conn->prepare("
                                SELECT COUNT(*) as unread_count 
                                FROM admin_messages 
                                WHERE user_id = ? AND is_from_admin = 0 AND is_read = 0
                            ");
                            $stmt->bind_param("i", $user['user_id']);
                            $stmt->execute();
                            $unread_result = $stmt->get_result()->fetch_assoc();
                            $unread_count = $unread_result['unread_count'];
                            $stmt->close();

                            $preview_text = '';
                            if ($last_msg) {
                                if ($last_msg['is_unsent']) {
                                    $preview_text = 'Message unsent';
                                } else {
                                    $sender_prefix = $last_msg['is_from_admin'] ? 'You: ' : '';
                                    if (!empty($last_msg['image_path']) && empty($last_msg['message_text'])) {
                                        $preview_text = $sender_prefix . 'Sent an image';
                                    } elseif (!empty($last_msg['image_path'])) {
                                        $preview_text = $sender_prefix . htmlspecialchars($last_msg['message_text']);
                                    } else {
                                        $preview_text = $sender_prefix . htmlspecialchars($last_msg['message_text']);
                                    }
                                }
                            } else {
                                $preview_text = 'No messages yet';
                            }
                        ?>
                        <a href="admin_messages.php?user_id=<?php echo $user['user_id']; ?><?php echo !empty($search_term) ? '&search=' . urlencode($search_term) : ''; ?>" 
                           class="block p-4 border-b border-gray-100 conversation-item transition duration-150 ease-in-out rounded-lg m-2 
                           <?php echo $target_user_id == $user['user_id'] ? 'active-conversation text-white' : 'text-gray-900'; ?>">
                            <div class="flex items-center space-x-3">
                                <!-- User Avatar -->
                                <div class="w-12 h-12 rounded-full bg-gray-300 flex items-center justify-center text-gray-700 font-semibold text-lg">
                                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                </div>
                                
                                <!-- Conversation Info -->
                                <div class="flex-1 min-w-0">
                                    <div class="flex justify-between items-center">
                                        <h3 class="font-bold text-sm truncate 
                                        <?php echo $target_user_id == $user['user_id'] ? 'text-white' : 'text-gray-800'; ?>">
                                            <?php echo htmlspecialchars($user['username']); ?>
                                        </h3>
                                        <span class="text-xs 
                                        <?php echo $target_user_id == $user['user_id'] ? 'text-indigo-200' : 'text-gray-500'; ?>">
                                            <?php echo $last_msg ? date('g:i A', strtotime($last_msg['created_at'])) : ''; ?>
                                        </span>
                                    </div>
                                    <p class="text-sm truncate mt-1 
                                    <?php echo $target_user_id == $user['user_id'] ? 'text-indigo-100' : ($unread_count > 0 ? 'font-semibold text-gray-900' : 'text-gray-500'); ?>">
                                        <?php echo $preview_text; ?>
                                    </p>
                                </div>
                            </div>
                            
                            <!-- Unread Badge -->
                            <?php if ($unread_count > 0 && $target_user_id != $user['user_id']): ?>
                            <div class="absolute right-4 top-1/2 transform -translate-y-1/2">
                                <span class="bg-red-500 text-white text-xs font-bold rounded-full px-2 py-1 min-w-5 h-5 flex items-center justify-center">
                                    <?php echo $unread_count > 99 ? '99+' : $unread_count; ?>
                                </span>
                            </div>
                            <?php endif; ?>
                        </a>
                        <?php endforeach; ?>
                    <?php elseif (empty($search_term)): ?>
                    <!-- No conversations at all -->
                    <div class="p-8 text-center text-gray-500">
                        <i class="fas fa-comments text-4xl mb-4 text-gray-300"></i>
                        <p class="text-sm">No conversations yet</p>
                        <p class="text-xs text-gray-400 mt-1">Users' messages will appear here.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php else: ?>
            <!-- User Sidebar - Welcome Section -->
            <div class="w-full md:w-1/3 sidebar flex flex-col">
                <!-- Welcome Header -->
                <div class="p-6 border-b border-gray-200 bg-gradient-to-br from-indigo-500 to-purple-600 text-white">
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="w-12 h-12 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                            <i class="fas fa-headset text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold">Support Center</h2>
                            <p class="text-indigo-100 text-sm">We're here to help</p>
                        </div>
                    </div>
                </div>

                <!-- Quick Help Section -->
                <div class="p-6 border-b border-gray-200">
                    <h3 class="font-bold text-gray-800 mb-3 flex items-center">
                        <i class="fas fa-lightbulb text-yellow-500 mr-2"></i>
                        Quick Help
                    </h3>
                    <div class="space-y-2">
                        <div class="bg-blue-50 p-3 rounded-lg">
                            <p class="text-sm text-blue-800 font-medium">Need immediate assistance?</p>
                            <p class="text-xs text-blue-600">Our admin team typically responds within minutes</p>
                        </div>
                        <div class="bg-green-50 p-3 rounded-lg">
                            <p class="text-sm text-green-800 font-medium">Send photos</p>
                            <p class="text-xs text-green-600">Attach images to help us understand your concern better</p>
                        </div>
                    </div>
                </div>

                <!-- Chat Tips -->
                <div class="p-6">
                    <h3 class="font-bold text-gray-800 mb-3 flex items-center">
                        <i class="fas fa-star text-purple-500 mr-2"></i>
                        Chat Tips
                    </h3>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li class="flex items-start">
                            <i class="fas fa-check text-green-500 mt-1 mr-2 text-xs"></i>
                            <span>Be specific about your concern</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check text-green-500 mt-1 mr-2 text-xs"></i>
                            <span>Include relevant details and photos</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check text-green-500 mt-1 mr-2 text-xs"></i>
                            <span>We're available 24/7 to assist you</span>
                        </li>
                    </ul>
                </div>

                <!-- Contact Information -->
                <div class="p-6 border-t border-gray-200 mt-auto">
                    <h3 class="font-bold text-gray-800 mb-3 flex items-center">
                        <i class="fas fa-info-circle text-indigo-500 mr-2"></i>
                        Contact Info
                    </h3>
                    <div class="space-y-2 text-sm text-gray-600">
                        <p class="flex items-center">
                            <i class="fas fa-clock text-gray-400 mr-2 w-4"></i>
                            Available 24/7
                        </p>
                        <p class="flex items-center">
                            <i class="fas fa-shield-alt text-gray-400 mr-2 w-4"></i>
                            Secure & Private
                        </p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Messages Area -->
            <div class="flex-1 flex flex-col <?php echo $is_admin ? 'border-l border-gray-200' : ''; ?>">
                <?php if ($is_admin && !$target_user_id): ?>
                <!-- Admin - No user selected -->
                <div class="flex-1 flex flex-col items-center justify-center p-8 bg-gray-50">
                    <div class="text-center text-gray-500">
                        <i class="fas fa-comment-dots text-6xl mb-4 text-gray-300"></i>
                        <h3 class="text-xl font-semibold mb-2">Select a Conversation</h3>
                        <p class="text-sm">Choose a chat from the left sidebar to start messaging.</p>
                    </div>
                </div>
                <?php else: ?>
                <!-- Chat Header -->
                <div class="chat-header p-4 flex justify-between items-center">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-full bg-gray-300 flex items-center justify-center text-gray-700 font-semibold text-lg">
                            <?php 
                            if ($is_admin) {
                                echo $target_user_id ? strtoupper(substr($target_username, 0, 1)) : '<i class="fas fa-users"></i>';
                            } else {
                                echo '<i class="fas fa-user-shield"></i>';
                            }
                            ?>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-800">
                                <?php 
                                if ($is_admin && !$target_user_id) {
                                    echo 'Select a Conversation';
                                } else {
                                    echo htmlspecialchars($target_username);
                                }
                                ?>
                            </h3>
                            <p class="text-xs flex items-center <?php echo $target_user_id ? 'text-green-500' : 'text-gray-500'; ?>">
                                <?php if ($target_user_id): ?>
                                    <span class="h-2 w-2 rounded-full bg-green-500 mr-1"></span>Active now
                                <?php else: ?>
                                    <span>Select a user to start chatting</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Messages Container -->
                <div class="flex-1 message-container bg-gray-50">
                    <?php
                    if ($is_admin && $target_user_id) {
                        $stmt = $conn->prepare("SELECT * FROM admin_messages WHERE user_id = ? ORDER BY created_at ASC");
                        $stmt->bind_param("i", $target_user_id);
                    } elseif (!$is_admin) {
                        $stmt = $conn->prepare("SELECT * FROM admin_messages WHERE user_id = ? ORDER BY created_at ASC");
                        $stmt->bind_param("i", $current_id);
                    }

                    if (isset($stmt)) {
                        $stmt->execute();
                        $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                        // Mark messages as read for non-admin users
                         if (!$is_admin && $current_id) {
                            $stmt_read = $conn->prepare("UPDATE admin_messages SET is_read = 1 WHERE user_id = ? AND is_from_admin = 1 AND is_read = 0");
                            $stmt_read->bind_param("i", $current_id);
                            $stmt_read->execute();
                            $stmt_read->close();
                        }
                        $stmt->close();
                    } else {
                        $messages = [];
                    }
                    
                    foreach ($messages as $msg): 
                        $is_own_message = ($is_admin && $msg['is_from_admin'] && $current_id == $msg['admin_id']) || (!$is_admin && !$msg['is_from_admin']);
                        $sender_display = $msg['is_from_admin'] ? 'Admin' : htmlspecialchars($msg['username']);
                        $is_unsent = $msg['is_unsent'] ?? false;
                    ?>
                    <!-- Message wrapper -->
                    <div class="message-wrapper <?php echo $is_own_message ? 'own-message' : 'other-message'; ?>">
                        
                        <?php if ($is_own_message && !$is_unsent): ?>
                        <!-- 3-Dot Menu - Positioned right next to the message bubble EXACTLY LIKE YOUR REFERENCE -->
                        <div class="dropdown-container">
                            <button type="button" 
                                    id="options-menu-<?php echo $msg['id']; ?>" 
                                    data-message-id="<?php echo $msg['id']; ?>"
                                    onclick="toggleDropdown(this)"
                                    class="p-1 rounded-full text-gray-400 hover:text-gray-600 transition duration-200 focus:outline-none" 
                                    aria-expanded="false" 
                                    aria-haspopup="true">
                                <i class="fas fa-ellipsis-v text-xs"></i>
                            </button>
                            
                            <!-- Dropdown panel -->
                            <div id="dropdown-<?php echo $msg['id']; ?>" 
                                 class="dropdown-menu hidden bg-white rounded-md shadow-lg border border-gray-200" 
                                 role="menu" aria-orientation="vertical" aria-labelledby="options-menu-<?php echo $msg['id']; ?>">
                                <div class="py-1" role="none">
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to unsend this message?')" class="w-full">
                                        <input type="hidden" name="delete_message" value="1">
                                        <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                        <button type="submit" 
                                                class="w-full text-left flex items-center px-4 py-2 text-sm text-red-600 hover:bg-gray-100 transition duration-150" 
                                                role="menuitem">
                                            <i class="fas fa-trash-alt mr-2 text-xs"></i>
                                            Unsend Message
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- MESSAGE BUBBLE -->
                        <div class="message-bubble px-4 py-2 text-sm break-words shadow-md 
                            <?php echo $is_own_message ? 'user-message' : 'admin-message'; ?>
                            <?php echo $is_unsent ? 'unsent-message' : ''; ?>">
                            
                            <?php if (!$is_own_message && !$is_unsent): ?>
                                <p class="text-xs font-semibold mb-1 <?php echo $is_admin ? 'text-indigo-600' : 'text-gray-700'; ?>">
                                    <?php echo $sender_display; ?>
                                </p>
                            <?php endif; ?>
                            
                            <?php if ($msg['image_path'] && !$is_unsent): ?>
                            <img src="uploads/<?php echo htmlspecialchars($msg['image_path']); ?>" 
                                 alt="Message image" 
                                 class="rounded-lg mb-2 max-w-full h-auto cursor-pointer shadow-sm border border-gray-200"
                                 onclick="viewImage(this.src)">
                            <?php endif; ?>
                            
                            <?php if ($msg['message_text']): ?>
                            <p class="whitespace-pre-wrap" style="white-space: normal;">
                                <?php 
                                if ($is_unsent) {
                                    // Display appropriate unsent message text based on perspective
                                    if ($is_admin) {
                                        // Admin's perspective
                                        if ($msg['unsent_by'] === 'admin') {
                                            echo "You unsent a message";
                                        } else {
                                            echo "User unsent a message";
                                        }
                                    } else {
                                        // User's perspective
                                        if ($msg['unsent_by'] === 'admin') {
                                            echo "Admin unsent a message";
                                        } else {
                                            echo "You unsent a message";
                                        }
                                    }
                                } else {
                                    echo htmlspecialchars($msg['message_text']);
                                }
                                ?>
                            </p>
                            <?php endif; ?>
                            
                            <div class="text-xs mt-1 <?php echo $is_own_message ? 'text-indigo-200' : 'text-gray-500'; ?> text-right">
                                <?php echo date('g:i A', strtotime($msg['created_at'])); ?>
                            </div>
                        </div>
                        
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($messages)): ?>
                    <div class="text-center text-gray-500 py-8">
                        <i class="fas fa-comment-slash text-4xl mb-4 text-gray-300"></i>
                        <p class="text-lg font-semibold">Start the Conversation</p>
                        <p class="text-sm text-gray-400 mt-1">Send a message to <?php echo $is_admin ? htmlspecialchars($target_username) : 'the PetConnect Admin team'; ?>.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Message Input Area -->
                <?php if ($is_admin && !$target_user_id): ?>
                <div class="message-input-area bg-gray-100">
                    <div class="text-center text-gray-500 py-4">
                        <i class="fas fa-comment-slash text-2xl mb-2"></i>
                        <p class="text-sm">Select a conversation to start messaging</p>
                    </div>
                </div>
                <?php else: ?>
                <div class="message-input-area">
                    <!-- Image Preview Container -->
                    <div id="imagePreviewContainer" class="hidden image-preview-container p-2">
                        <img id="imagePreview" src="" alt="Selected image preview" class="w-full h-full object-cover rounded">
                        <button type="button" onclick="clearImage()" class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-red-500 text-white flex items-center justify-center text-xs shadow-lg hover:bg-red-600 transition duration-150">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <form method="POST" enctype="multipart/form-data" class="flex items-end space-x-2">
                        <?php if ($is_admin && $target_user_id): ?>
                        <input type="hidden" name="target_user_id" value="<?php echo $target_user_id; ?>">
                        <?php endif; ?>
                        
                        <!-- File Input -->
                        <input type="file" id="message_image" name="message_image" accept="image/*" class="hidden" onchange="previewImage(event)">
                        
                        <!-- Attachment Button -->
                        <button type="button" onclick="document.getElementById('message_image').click()" 
                                class="w-10 h-10 rounded-full bg-indigo-500 text-white flex items-center justify-center hover:bg-indigo-600 transition duration-200 shadow-md flex-shrink-0">
                            <i class="fas fa-paperclip text-sm"></i>
                        </button>
                        
                        <!-- Message Input -->
                        <textarea name="message_text" id="message_text" placeholder="Send message here..." rows="1" 
                                  oninput="autoExpand(this)"
                                  class="flex-1 px-4 py-2.5 bg-gray-100 rounded-2xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm resize-none"
                                  style="max-height: 100px;"></textarea>
                        
                        <!-- Send Button -->
                        <button type="submit" name="send_message" 
                                class="w-10 h-10 rounded-full bg-green-500 text-white flex items-center justify-center hover:bg-green-600 transition duration-200 shadow-md flex-shrink-0">
                            <i class="fas fa-arrow-up text-sm"></i>
                        </button>
                    </form>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Image Modal -->
    <div id="imageModal" class="hidden fixed inset-0 bg-black bg-opacity-90 z-50 flex items-center justify-center" onclick="closeImageModal()">
        <div class="max-w-4xl max-h-full p-4" onclick="event.stopPropagation()">
            <img id="modalImage" src="" alt="Full size image" class="max-w-full max-h-full rounded-lg shadow-2xl">
            <button onclick="closeImageModal()" class="absolute top-4 right-4 text-white text-2xl bg-black bg-opacity-50 rounded-full w-10 h-10 flex items-center justify-center hover:bg-opacity-70 transition duration-200">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    <script>
        // Store the currently open dropdown ID
        let openDropdownId = null;

        // --- Dropdown Toggle Logic ---
        function toggleDropdown(button) {
            const messageId = button.getAttribute('data-message-id');
            const dropdown = document.getElementById('dropdown-' + messageId);

            if (dropdown.classList.contains('hidden')) {
                // Close any currently open dropdown
                if (openDropdownId) {
                    const currentlyOpenDropdown = document.getElementById('dropdown-' + openDropdownId);
                    if (currentlyOpenDropdown) {
                        currentlyOpenDropdown.classList.add('hidden');
                    }
                }
                
                // Open the new dropdown
                dropdown.classList.remove('hidden');
                openDropdownId = messageId;
            } else {
                // Close the current dropdown
                dropdown.classList.add('hidden');
                openDropdownId = null;
            }
        }

        // Close dropdown when clicking outside
        window.onclick = function(event) {
            // Check if the click target is outside of any dropdown button or dropdown menu
            const isButton = event.target.closest('[id^="options-menu-"]');
            const isMenu = event.target.closest('.dropdown-menu');

            if (openDropdownId && !isButton && !isMenu) {
                const currentlyOpenDropdown = document.getElementById('dropdown-' + openDropdownId);
                if (currentlyOpenDropdown) {
                    currentlyOpenDropdown.classList.add('hidden');
                }
                openDropdownId = null;
            }
        }

        // --- Image Preview Logic ---
        function previewImage(event) {
            const file = event.target.files[0];
            const previewContainer = document.getElementById('imagePreviewContainer');
            const previewImage = document.getElementById('imagePreview');
            const messageInput = document.getElementById('message_text');

            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImage.src = e.target.result;
                    previewContainer.classList.remove('hidden');
                }
                reader.readAsDataURL(file);
                messageInput.focus();
            } else {
                previewContainer.classList.add('hidden');
                previewImage.src = '';
            }
        }
        
        function clearImage() {
            document.getElementById('message_image').value = '';
            document.getElementById('imagePreviewContainer').classList.add('hidden');
            document.getElementById('imagePreview').src = '';
            document.getElementById('message_text').focus();
        }

        // --- Image Modal Logic ---
        function viewImage(src) {
            document.getElementById('modalImage').src = src;
            document.getElementById('imageModal').classList.remove('hidden');
        }
        
        function closeImageModal() {
            document.getElementById('imageModal').classList.add('hidden');
        }
        
        // --- Auto-Scroll & Focus ---
        const messageContainer = document.querySelector('.message-container');
        if (messageContainer) {
            window.addEventListener('load', () => {
                messageContainer.scrollTop = messageContainer.scrollHeight;
            });
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const messageInput = document.querySelector('textarea[name="message_text"]');
            if (messageInput) {
                messageInput.focus();
            }
        });

        // --- Textarea Auto-Expand ---
        function autoExpand(field) {
            field.style.height = 'auto';
            field.style.height = (field.scrollHeight) + 'px';
        }

        // --- Mark messages as read for Admin ---
        <?php if ($is_admin && $target_user_id): ?>
        fetch('mark_messages_read.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'user_id=<?php echo $target_user_id; ?>'
        }).catch(error => console.log('Error marking messages as read:', error));
        <?php endif; ?>
    </script>
</body>
</html>
<?php $conn->close(); ?>