<?php
// MOVE session_start() to the very top
session_start();
include 'header.php';
include 'db_connect.php';

// Remove the session_start() from header.php if it's there
// and make sure there's no whitespace or output before <?php

if (!isset($_SESSION['userID']) && !isset($_SESSION['adminID'])) {
    header("Location: login.php");
    exit();
}

$userID = $_SESSION['userID'] ?? null;
$username = $_SESSION['username'] ?? 'User';
$viewing_posts = true;

// ADD THIS LINE to check if user is admin
$is_admin = isset($_SESSION['adminID']);

if (isset($_GET['view']) && $_GET['view'] == 'favorites') {
    $viewing_posts = false;
}

// Handle status messages
$status_message = '';
if (isset($_GET['status'])) {
    switch ($_GET['status']) {
        case 'deleted':
            $status_message = '<div class="auth-message bg-green-100 text-green-700 py-2 px-4 rounded mb-4">Post successfully deleted.</div>';
            break;
        case 'error':
            $status_message = '<div class="auth-message bg-red-100 text-red-700 py-2 px-4 rounded mb-4">Error deleting post.</div>';
            break;
    }
}

// Fetch user's content or all posts for admin
if ($viewing_posts && $userID) {
    $stmt = $conn->prepare("SELECT p.*, u.username FROM posts p JOIN users u ON p.userID = u.userID WHERE p.userID = ? ORDER BY p.created_at DESC");
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $result = $stmt->get_result();
    $content = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else if ($viewing_posts && $is_admin) {
    // Admin viewing posts - show all posts
    $stmt = $conn->prepare("SELECT p.*, u.username FROM posts p JOIN users u ON p.userID = u.userID ORDER BY p.created_at DESC");
    $stmt->execute();
    $result = $stmt->get_result();
    $content = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $stmt = $conn->prepare("SELECT p.*, u.username FROM favorites f JOIN posts p ON f.postID = p.postID JOIN users u ON p.userID = u.userID WHERE f.userID = ? ORDER BY f.created_at DESC");
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $result = $stmt->get_result();
    $content = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>

<main>
    <div class="container mx-auto px-4 py-8">
        <div class="bg-white p-8 rounded-lg shadow-lg text-center max-w-4xl mx-auto">
            <div class="flex justify-center mb-6">
                <div class="w-24 h-24 rounded-full bg-gray-200 flex items-center justify-center text-gray-500">
                    <i class="fas fa-user-circle fa-4x"></i>
                </div>
            </div>
            <h2 class="text-3xl font-bold mb-2"><?php echo htmlspecialchars($username); ?><?php echo $is_admin ? ' (Admin)' : ''; ?></h2>
            <p class="text-gray-600 mb-6">Welcome to your profile page.</p>
            
            <?php echo $status_message; ?>

            <div class="flex justify-center space-x-4 mb-8">
                <a href="myaccount.php" class="px-6 py-2 rounded-full font-semibold transition-all duration-300 <?php echo $viewing_posts ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                    <?php echo $is_admin ? 'All Posts' : 'MyPosts'; ?>
                </a>
                <a href="admin_messages.php<?php echo $is_admin ? '' : '?user_id=' . $userID; ?>" class="px-6 py-2 rounded-full font-semibold bg-purple-500 text-white hover:bg-purple-600 transition-all duration-300">
                    <?php echo $is_admin ? 'Admin Messages' : 'Contact Admin'; ?>
                </a>
                <button onclick="generateAccountPDF()" class="px-6 py-2 rounded-full font-semibold bg-green-600 text-white hover:bg-green-700 transition-all duration-300">
                    MyAccount
                </button>
            </div>
            
            <div class="space-y-6">
                <?php if (!empty($content)): ?>
                    <?php foreach ($content as $post): ?>
                        <div class="bg-gray-50 p-6 rounded-lg shadow-inner">
                            <div class="flex justify-between items-start mb-4">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center text-gray-500">
                                        <i class="fas fa-user-circle fa-2x"></i>
                                    </div>
                                    <div class="ml-4 text-left">
                                        <h4 class="font-semibold text-gray-800"><?php echo htmlspecialchars($post['username']); ?></h4>
                                        <p class="text-xs text-gray-500"><?php echo date("F j, Y, g:i a", strtotime($post['created_at'])); ?></p>
                                    </div>
                                </div>

                                <?php if ($viewing_posts && ($is_admin || (!$is_admin && $userID == $post['userID']))): ?>
                                    <form method="POST" action="delete_post.php" onsubmit="return confirm('Are you sure you want to delete this post?');">
                                        <input type="hidden" name="postID" value="<?php echo htmlspecialchars($post['postID']); ?>">
                                        <input type="hidden" name="is_admin" value="<?php echo $is_admin ? '1' : '0'; ?>">
                                        <button type="submit" class="bg-red-100 text-red-600 hover:bg-red-200 p-2 rounded-full transition duration-150" title="Delete Post">
                                            <i class="fas fa-trash-alt text-lg"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            
                            <p class="text-gray-700 text-left mb-4">
                                <?php 
                                if (isset($post['is_deleted_by_admin']) && $post['is_deleted_by_admin']) {
                                    echo '<em class="text-gray-500">This post was deleted by admin</em>';
                                } else {
                                    echo htmlspecialchars($post['postInfo']);
                                }
                                ?>
                            </p>
                            
                            <?php if (!empty($post['photoID']) && !(isset($post['is_deleted_by_admin']) && $post['is_deleted_by_admin'])): ?>
                                <div class="w-full bg-gray-200 rounded-lg shadow-inner overflow-hidden mb-4">
                                    <img src="uploads/<?php echo htmlspecialchars($post['photoID']); ?>" alt="Pet Post Image" class="w-full h-auto">
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-gray-600">
                        <?php 
                        if ($is_admin) {
                            echo 'No posts found.';
                        } else {
                            echo $viewing_posts ? 'You have not made any posts yet.' : 'You have no favorite posts yet.';
                        }
                        ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script>
function generateAccountPDF() {
    // Show loading state
    const button = event.target;
    const originalText = button.textContent;
    button.textContent = 'Generating PDF...';
    button.disabled = true;

    fetch('generate_pdf.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
    })
    .then(response => {
        if (!response.ok) {
            // If response is not OK, try to get error message
            return response.text().then(text => {
                throw new Error(`Server error: ${response.status} - ${text}`);
            });
        }
        
        // Check if response is PDF
        const contentType = response.headers.get('content-type');
        if (contentType && contentType.includes('application/pdf')) {
            return response.blob();
        } else {
            // If not PDF, it might be an error message
            return response.text().then(text => {
                throw new Error(`Unexpected response: ${text}`);
            });
        }
    })
    .then(blob => {
        if (blob.size === 0) {
            throw new Error('PDF is empty');
        }
        
        // Create a blob URL and open in new tab for viewing
        const url = window.URL.createObjectURL(blob);
        const newTab = window.open(url, '_blank');
        
        if (!newTab) {
            // If popup blocked, offer download instead
            const a = document.createElement('a');
            a.style.display = 'none';
            a.href = url;
            a.download = 'PetConnect_Account_Report.pdf';
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
        }
        
        // Reset button
        button.textContent = originalText;
        button.disabled = false;
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error generating PDF: ' + error.message);
        button.textContent = originalText;
        button.disabled = false;
    });
}
</script>

<?php include 'footer.php'; ?>