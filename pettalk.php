<?php
session_start();
include 'header.php';
include 'db_connect.php';

// Generate unique guest ID if not exists
if (!isset($_SESSION['userID']) && !isset($_SESSION['guestID']) && !isset($_SESSION['adminID'])) {
    $_SESSION['guestID'] = 'Guest_' . rand(10, 999);
}

// Simple session check
$is_guest = isset($_SESSION['guestID']);
$is_admin = isset($_SESSION['adminID']);

// Handle post creation (for logged in users AND admins)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_post']) && (isset($_SESSION['userID']) || isset($_SESSION['adminID']))) {
    $postInfo = $_POST['post_info'];
    $petClassification = $_POST['pet_classification'] ?? '';
    $petBreed = $_POST['pet_breed'] ?? '';
    $photoID = null;

    // Use userID for regular users, for admins we need to handle differently
    $userID = isset($_SESSION['userID']) ? $_SESSION['userID'] : null;
    
    // For admin posts, we need to create a user record or use a system account
    // For now, we'll use a placeholder or the admin's associated user account
    if ($is_admin && !$userID) {
        // If admin doesn't have associated userID, we'll need to handle this
        // For simplicity, let's assume admins can also post as themselves
        // We'll use a special userID or create posts with admin username
        $userID = null; // This will need to be handled in your posts table structure
        // Since your posts table requires userID, we need to either:
        // 1. Create a system user for admin posts, or
        // 2. Modify the posts table to allow admin posts
    }

    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $photo_name = uniqid() . '-' . basename($_FILES['photo']['name']);
        $target_file = $target_dir . $photo_name;
        
        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
            $photoID = $photo_name;
        }
    }

    // For admin posts, we need to handle the userID situation
    if ($is_admin) {
        // If admin has an associated userID in the admins table, use that
        // Otherwise, we need to create a post with admin username
        // Let's check if admin has user_id in admins table
        $admin_id = $_SESSION['adminID'];
        $stmt = $conn->prepare("SELECT user_id FROM admins WHERE adminID = ?");
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin_data = $result->fetch_assoc();
        $stmt->close();
        
        if ($admin_data && $admin_data['user_id']) {
            $userID = $admin_data['user_id'];
        } else {
            // If no associated user, we'll need to create posts differently
            // For now, let's use a placeholder - you may want to modify your database structure
            // to allow posts from admins directly
            $userID = null;
        }
    }

    if ($userID) {
        $stmt = $conn->prepare("INSERT INTO posts (userID, postInfo, petClassification, petBreed, photoID) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $userID, $postInfo, $petClassification, $petBreed, $photoID);
        if ($stmt->execute()) {
            echo '<script>window.location.href = "pettalk.php";</script>';
            exit();
        }
        $stmt->close();
    }
}

// Get all posts with comment counts
$posts = $conn->query("
    SELECT p.*, u.username,
    (SELECT COUNT(*) FROM reactions WHERE postID = p.postID AND reaction_type = 'like') as like_count,
    (SELECT COUNT(*) FROM reactions WHERE postID = p.postID AND reaction_type = 'dislike') as dislike_count,
    (SELECT COUNT(*) FROM comments WHERE postID = p.postID) as comment_count
    FROM posts p 
    LEFT JOIN users u ON p.userID = u.userID 
    ORDER BY p.created_at DESC
");
?>

<main>
    <div class="container mx-auto px-4 py-8">
        <div class="flex flex-col md:flex-row gap-8">
            <!-- Create Post Sidebar -->
            <div class="md:w-1/3">
                <div class="bg-white rounded-lg shadow-lg p-6 sticky top-24">
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">Create a new post</h2>
                    <?php if (isset($_SESSION['userID']) || isset($_SESSION['adminID'])): ?>
                        <!-- Logged in user OR admin form -->
                        <form action="pettalk.php" method="post" enctype="multipart/form-data" class="space-y-4">
                            <!-- UPDATED PHOTO UPLOAD SECTION -->
                            <div>
                                <label for="photo-upload" id="photoLabelContainer" 
                                    class="flex items-center justify-center border rounded-lg cursor-pointer text-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500 transition duration-300 relative overflow-hidden photo-upload-container bg-gray-200 hover:bg-gray-50 border-gray-300">
                                    
                                    <!-- Default Content (Icon and Text) -->
                                    <span id="defaultPhotoContent" class="flex flex-col items-center justify-center p-4">
                                        <i class="fas fa-camera text-2xl mb-2"></i>
                                        <span class="text-sm font-semibold">Add a photo (Optional)</span>
                                    </span>

                                    <!-- The preview image (Hidden initially) -->
                                    <img id="photoPreview" src="" alt="Photo Preview" class="absolute inset-0 w-full h-full object-cover hidden">
                                    
                                    <!-- The remove button (Hidden initially) -->
                                    <button type="button" id="removePhotoBtn" title="Remove Photo"
                                            class="absolute top-1 right-1 p-1 text-white bg-red-500 hover:bg-red-700 rounded-full shadow-lg z-10 hidden transition duration-150 remove-photo-btn">
                                        <i class="fas fa-times text-xs"></i>
                                    </button>
                                </label>
                                
                                <!-- The hidden file input field -->
                                <input type="file" name="photo" id="photo-upload" accept="image/*" class="hidden">
                            </div>
                            <!-- END OF UPDATED PHOTO UPLOAD SECTION -->
                            
                            <div>
                                <textarea name="post_info" rows="4" placeholder="What's on your mind? *" required class="w-full px-4 py-2 border rounded-lg"></textarea>
                            </div>
                           <div>
                                <select name="pet_classification" class="w-full px-4 py-2 border rounded-lg">
                                    <option value="">Pet Classification (optional)</option>
                                    <option value="cat">Cat</option>
                                    <option value="dog">Dog</option>
                                    <option value="bird">Bird</option>
                                    <option value="fish">Fish</option>
                                    <option value="rabbit">Rabbit</option>
                                    <option value="hamster">Hamster</option>
                                    <option value="reptiles">Reptiles</option>
                                </select>
                            </div>
                            <div>
                                <input type="text" name="pet_breed" placeholder="Pet Breed (Optional)" class="w-full px-4 py-2 border rounded-lg">
                            </div>
                            <button type="submit" name="submit_post" class="w-full bg-blue-500 text-white py-2 rounded-full font-semibold">Post</button>
                        </form>
                    <?php else: ?>
                        <!-- Not logged in message -->
                        <div class="text-center p-4 bg-gray-100 rounded-lg">
                            <p class="text-gray-700 mb-4">You must be logged in to create a post.</p>
                            <button onclick="showModal('signup')" class="bg-green-500 text-white px-6 py-2 rounded-full font-semibold mr-2">Sign Up</button>
                            <button onclick="showModal('login')" class="bg-blue-500 text-white px-6 py-2 rounded-full font-semibold">Log In</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Posts Feed -->
            <div class="md:w-2/3">
                <div class="space-y-6">
                    <?php if ($posts && $posts->num_rows > 0): ?>
                        <?php while($post = $posts->fetch_assoc()): ?>
                            <?php $is_deleted_by_admin = isset($post['is_deleted_by_admin']) && $post['is_deleted_by_admin']; ?>
                            <div class="bg-white rounded-lg shadow-lg p-6">
                                <div class="flex items-center mb-4">
                                    <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center text-gray-500">
                                        <i class="fas fa-user-circle fa-2x"></i>
                                    </div>
                                    <div class="ml-4">
                                        <h3 class="font-bold text-lg text-gray-800"><?php echo htmlspecialchars($post['username']); ?></h3>
                                        <p class="text-sm text-gray-500"><?php echo date("F j, Y, g:i a", strtotime($post['created_at'])); ?></p>
                                    </div>
                                </div>
                                <p class="text-gray-700 mb-4">
                                    <?php 
                                    if ($is_deleted_by_admin) {
                                        echo '<em class="text-gray-500">This post was deleted by admin</em>';
                                    } else {
                                        echo htmlspecialchars($post['postInfo']);
                                    }
                                    ?>
                                </p>
                                
                                <?php if (!$is_deleted_by_admin): ?>
                                    <?php if (!empty($post['petClassification']) || !empty($post['petBreed'])): ?>
                                        <div class="flex flex-wrap gap-2 text-sm text-gray-600 mb-4">
                                            <?php if (!empty($post['petClassification'])): ?>
                                                <span class="bg-gray-200 rounded-full px-3 py-1"><?php echo htmlspecialchars($post['petClassification']); ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($post['petBreed'])): ?>
                                                <span class="bg-gray-200 rounded-full px-3 py-1"><?php echo htmlspecialchars($post['petBreed']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($post['photoID'])): ?>
                                        <div class="bg-gray-200 rounded-lg shadow-inner overflow-hidden mb-4">
                                            <img src="uploads/<?php echo htmlspecialchars($post['photoID']); ?>" alt="Pet Photo" class="w-full h-auto">
                                        </div>
                                    <?php endif; ?>
                                
                                    <!-- Reactions and Comments - ONLY SHOW IF NOT DELETED BY ADMIN -->
                                    <div class="flex items-center justify-between mt-4 text-gray-600">
                                        <div class="flex space-x-4">
                                            <button class="flex items-center space-x-1 hover:text-blue-500 reaction-btn" 
                                                    data-post-id="<?php echo $post['postID']; ?>" 
                                                    data-reaction-type="like">
                                                <i class="fas fa-thumbs-up"></i>
                                                <span class="like-count"><?php echo $post['like_count']; ?></span>
                                            </button>
                                            
                                            <button class="flex items-center space-x-1 hover:text-red-500 reaction-btn" 
                                                    data-post-id="<?php echo $post['postID']; ?>" 
                                                    data-reaction-type="dislike">
                                                <i class="fas fa-thumbs-down"></i>
                                                <span class="dislike-count"><?php echo $post['dislike_count']; ?></span>
                                            </button>
                                        </div>
                                        
                                        <button class="flex items-center space-x-1 hover:text-gray-800 comment-btn" 
                                                data-post-id="<?php echo $post['postID']; ?>">
                                            <i class="fas fa-comment"></i>
                                            <span>Comment</span>
                                            <?php if ($post['comment_count'] > 0): ?>
                                                <span class="bg-blue-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                                                    <?php echo $post['comment_count']; ?>
                                                </span>
                                            <?php endif; ?>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="bg-white p-6 rounded-lg shadow-lg text-center text-gray-600">
                            <p>No posts yet. Be the first to share your pet's story!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Comment Modal -->
<div id="comment-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-2xl max-h-[90vh] overflow-hidden">
        <div class="flex justify-between items-center p-6 border-b">
            <h3 class="text-xl font-bold text-gray-800">Comments</h3>
            <button id="close-comment-modal" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <div class="p-6 overflow-y-auto max-h-96" id="comments-container">
            <!-- Comments will be loaded here -->
        </div>
        
        <div class="p-6 border-t">
            <!-- COMMENT FORM - ALWAYS VISIBLE FOR GUESTS -->
            <form id="comment-form" class="flex gap-2">
                <input type="hidden" id="comment-post-id" name="postID">
                <input type="text" id="comment-text" name="commentText" placeholder="Write a comment..." 
                       class="flex-1 px-4 py-2 border rounded-full focus:outline-none focus:ring-2 focus:ring-blue-500">
                <button type="submit" class="bg-blue-500 text-white px-6 py-2 rounded-full font-semibold hover:bg-blue-600 transition duration-300">
                    Post
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// Global variables
let currentUserId = <?php echo isset($_SESSION['userID']) ? $_SESSION['userID'] : 'null'; ?>;
let currentGuestId = '<?php echo isset($_SESSION['guestID']) ? $_SESSION['guestID'] : ''; ?>';

// UPDATED PHOTO PREVIEW FUNCTIONALITY
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('photo-upload');
    const photoLabelContainer = document.getElementById('photoLabelContainer');
    const defaultContent = document.getElementById('defaultPhotoContent');
    const photoPreview = document.getElementById('photoPreview');
    const removeBtn = document.getElementById('removePhotoBtn');

    function showDefaultContent() {
        if (!defaultContent || !photoPreview || !removeBtn || !photoLabelContainer) return;

        defaultContent.classList.remove('hidden');
        photoPreview.classList.add('hidden');
        photoPreview.src = '';
        removeBtn.classList.add('hidden');
        
        // Restore default button styles
        photoLabelContainer.classList.add('bg-gray-200', 'hover:bg-gray-50', 'border-gray-300');
        photoLabelContainer.classList.remove('p-0', 'shadow-md', 'border-transparent');
    }

    // File Input Change Listener
    fileInput?.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const file = this.files[0];
            const reader = new FileReader();

            reader.onload = function(e) {
                if (!defaultContent || !photoPreview || !removeBtn || !photoLabelContainer) return;
                
                // Hide the default 'Add Photo' text and icon
                defaultContent.classList.add('hidden');
                
                // Set the image source and show the preview
                photoPreview.src = e.target.result;
                photoPreview.classList.remove('hidden');
                
                // Show the remove button
                removeBtn.classList.remove('hidden');
                
                // Update container style for preview appearance
                photoLabelContainer.classList.remove('bg-gray-200', 'hover:bg-gray-50', 'border-gray-300');
                photoLabelContainer.classList.add('p-0', 'shadow-md', 'border-transparent');
            }

            reader.readAsDataURL(file);
        } else {
            // If the user opened the dialog but didn't select a file, revert
            showDefaultContent();
        }
    });

    // Remove Button Listener
    removeBtn?.addEventListener('click', function(e) {
        e.preventDefault(); 
        e.stopPropagation();
        
        // Clear the file input value to cancel the upload
        if(fileInput) fileInput.value = '';
        
        // Restore the default appearance
        showDefaultContent();
    });
    
    // Initialize the button to its default state on page load
    showDefaultContent();
});

// REACTIONS - GUESTS CAN DEFINITELY REACT
document.querySelectorAll('.reaction-btn').forEach(button => {
    button.addEventListener('click', function() {
        const postID = this.dataset.postId;
        const reactionType = this.dataset.reactionType;
        
        fetch('reaction_handler.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `postID=${postID}&reactionType=${reactionType}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const postElement = this.closest('.bg-white');
                const likeCount = postElement.querySelector('.like-count');
                const dislikeCount = postElement.querySelector('.dislike-count');
                
                likeCount.textContent = data.like_count;
                dislikeCount.textContent = data.dislike_count;
                
                // Update button colors
                const likeBtn = postElement.querySelector('[data-reaction-type="like"]');
                const dislikeBtn = postElement.querySelector('[data-reaction-type="dislike"]');
                
                likeBtn.classList.remove('text-blue-500');
                dislikeBtn.classList.remove('text-red-500');
                
                if (data.user_reaction === 'like') {
                    likeBtn.classList.add('text-blue-500');
                } else if (data.user_reaction === 'dislike') {
                    dislikeBtn.classList.add('text-red-500');
                }
            }
        })
        .catch(error => console.error('Error:', error));
    });
});

// COMMENTS MODAL FUNCTIONALITY
const commentModal = document.getElementById('comment-modal');
const commentsContainer = document.getElementById('comments-container');
const commentForm = document.getElementById('comment-form');
const commentPostId = document.getElementById('comment-post-id');
const commentText = document.getElementById('comment-text');

document.querySelectorAll('.comment-btn').forEach(button => {
    button.addEventListener('click', function() {
        const postID = this.dataset.postId;
        commentPostId.value = postID;
        loadComments(postID);
        commentModal.classList.remove('hidden');
    });
});

document.getElementById('close-comment-modal').addEventListener('click', function() {
    commentModal.classList.add('hidden');
});

commentModal.addEventListener('click', function(e) {
    if (e.target === this) {
        commentModal.classList.add('hidden');
    }
});

async function loadComments(postID) {
    try {
        console.log('Loading comments for post:', postID);
        
        const response = await fetch(`comment_handler.php?action=get_comments&postID=${postID}`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        console.log('Comments response:', result);
        
        if (result.status === 'success') {
            console.log('Comments data:', result.comments);
            displayComments(result.comments);
            updateCommentCounter(postID, result.comments.length);
        } else {
            console.error('Error from server:', result.message);
            commentsContainer.innerHTML = '<p class="text-gray-500 text-center py-4">Error loading comments: ' + result.message + '</p>';
        }
    } catch (error) {
        console.error('Error loading comments:', error);
        commentsContainer.innerHTML = '<p class="text-gray-500 text-center py-4">Error loading comments. Check console for details.</p>';
    }
}

function displayComments(comments) {
    commentsContainer.innerHTML = '';
    
    if (comments.length === 0) {
        commentsContainer.innerHTML = '<p class="text-gray-500 text-center py-4">No comments yet. Be the first to comment!</p>';
        return;
    }
    
    comments.forEach(comment => {
        const commentElement = createCommentElement(comment);
        commentsContainer.appendChild(commentElement);
    });
}

function createCommentElement(comment) {
    const commentDiv = document.createElement('div');
    commentDiv.className = 'comment bg-gray-50 p-4 rounded-lg mb-3';
    commentDiv.dataset.commentId = comment.commentID;
    
    // Check if current user/guest owns this comment or is admin
    let isOwner = false;
    let isAdmin = <?php echo isset($_SESSION['adminID']) ? 'true' : 'false'; ?>;
    
    if (currentUserId && comment.userID == currentUserId) {
        // Logged in user owns this comment
        isOwner = true;
    } else if (currentGuestId && comment.guestID === currentGuestId) {
        // Current guest session owns this guest comment
        isOwner = true;
    }
    
    // Use the stored display_name directly
    let displayName = comment.display_name || 'Guest';
    
    // Check if comment was deleted by admin
    const isDeletedByAdmin = comment.is_deleted_by_admin == 1;
    
    // Ensure comment text is safe
    let commentText = '';
    if (isDeletedByAdmin) {
        commentText = '<em class="text-gray-500">This comment was deleted by admin</em>';
    } else {
        commentText = comment.commentText ? escapeHtml(comment.commentText) : '';
    }
    
    commentDiv.innerHTML = `
        <div class="flex justify-between items-start">
            <div class="flex-1">
                <div class="flex items-center space-x-2 mb-2">
                    <div class="w-8 h-8 rounded-full bg-gray-300 flex items-center justify-center">
                        <i class="fas fa-user text-gray-600 text-sm"></i>
                    </div>
                    <div>
                        <span class="font-semibold text-sm">${displayName}</span>
                        <span class="text-gray-500 text-xs ml-2">${formatDate(comment.created_at)}</span>
                    </div>
                </div>
                <p class="text-gray-700">${commentText}</p>
            </div>
            ${(isOwner || isAdmin) && !isDeletedByAdmin ? `
                <button onclick="deleteComment(${comment.commentID}, ${comment.postID})" 
                        class="text-red-500 hover:text-red-700 ml-2"
                        title="Delete comment">
                    <i class="fas fa-trash"></i>
                </button>
            ` : ''}
        </div>
    `;
    
    return commentDiv;
}

function updateCommentCounter(postID, count) {
    const commentBtn = document.querySelector(`.comment-btn[data-post-id="${postID}"]`);
    if (commentBtn) {
        let counterSpan = commentBtn.querySelector('.bg-blue-500');
        if (count > 0) {
            if (!counterSpan) {
                counterSpan = document.createElement('span');
                counterSpan.className = 'bg-blue-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center';
                commentBtn.appendChild(counterSpan);
            }
            counterSpan.textContent = count;
        } else if (counterSpan) {
            counterSpan.remove();
        }
    }
}

commentForm.addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const commentTextValue = commentText.value.trim();
    const postID = commentPostId.value;
    
    if (!commentTextValue) {
        alert('Please enter a comment');
        return;
    }
    
    // Show loading state
    const submitBtn = commentForm.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Posting...';
    submitBtn.disabled = true;
    
    try {
        const formData = new FormData();
        formData.append('action', 'post_comment');
        formData.append('postID', postID);
        formData.append('commentText', commentTextValue);
        
        const response = await fetch('comment_handler.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
        
        if (result.status === 'success') {
            commentText.value = '';
            await loadComments(postID);
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        console.error('Fetch error:', error);
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
        alert('Failed to post comment. Check console for details.');
    }
});

async function deleteComment(commentId, postId) {
    if (!confirm('Are you sure you want to delete this comment?')) {
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('action', 'delete_comment');
        formData.append('commentID', commentId);
        
        const response = await fetch('comment_handler.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.status === 'success') {
            await loadComments(postId);
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        console.error('Error deleting comment:', error);
        alert('Error deleting comment');
    }
}

// Utility functions
function formatDate(timestamp) {
    const date = new Date(timestamp);
    const now = new Date();
    const diff = now - date;
    
    if (diff < 60000) { // Less than 1 minute
        return 'Just now';
    } else if (diff < 3600000) { // Less than 1 hour
        return Math.floor(diff / 60000) + 'm ago';
    } else if (diff < 86400000) { // Less than 1 day
        return Math.floor(diff / 3600000) + 'h ago';
    } else {
        return date.toLocaleDateString();
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

<?php include 'footer.php'; ?>