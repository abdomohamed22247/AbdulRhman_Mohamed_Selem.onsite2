<?php
// Enable detailed errors for debugging (remove or disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session for flash messages
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

require_once 'config/database.php';

// Sanitize and validate post id
$post_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($post_id <= 0) {
  // Helpful message when no/invalid id provided
  die('Invalid post ID. Make sure you opened the post via its link (e.g. post.php?id=1).');
}

// Get post (only published)
try {
  $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND status = 'published'");
  $stmt->execute([$post_id]);
  $post = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  die('Database error: ' . $e->getMessage());
}

if (!$post) {
  die('Post not found or not published.');
}

// Increase views (ignore errors)
try {
  $pdo->prepare("UPDATE posts SET views = views + 1 WHERE id = ?")->execute([$post_id]);
} catch (Exception $e) {
  // non-fatal: continue showing the post even if increment fails
}

// Handle comment submission
$comment_message = '';
$comment_message_type = '';

// Check for flash message from session (after redirect)
if (isset($_SESSION['comment_flash_message'])) {
  $comment_message = $_SESSION['comment_flash_message'];
  $comment_message_type = $_SESSION['comment_flash_message_type'] ?? 'info';
  unset($_SESSION['comment_flash_message']);
  unset($_SESSION['comment_flash_message_type']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name']) && isset($_POST['email']) && isset($_POST['comment'])) {
  $name = trim($_POST['name']);
  $email = trim($_POST['email']);
  $comment_text = trim($_POST['comment']);

  if (!empty($name) && !empty($email) && !empty($comment_text)) {
    try {
      $stmt = $pdo->prepare("INSERT INTO comments (post_id, name, email, comment, status, created_at) VALUES (?, ?, ?, ?, 'pending', NOW())");
      $stmt->execute([$post_id, $name, $email, $comment_text]);
      $_SESSION['comment_flash_message'] = 'Your comment has been submitted and is pending approval.';
      $_SESSION['comment_flash_message_type'] = 'success';
      // Clear form by redirecting (PRG pattern)
      header('Location: post.php?id=' . $post_id);
      exit();
    } catch (Exception $e) {
      $comment_message = 'Error submitting comment: ' . $e->getMessage();
      $comment_message_type = 'danger';
    }
  } else {
    $comment_message = 'Please fill in all fields.';
    $comment_message_type = 'warning';
  }
}

// Fetch approved comments for this post
try {
  $stmt = $pdo->prepare("SELECT * FROM comments WHERE post_id = ? AND status = 'approved' ORDER BY created_at DESC");
  $stmt->execute([$post_id]);
  $approved_comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  $approved_comments = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>



  <title><?php echo $post['title']; ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet">
</head>

<body>
  <nav class="navbar navbar-dark bg-dark">
    <div class="container">
      <a class="navbar-brand" href="index.php">My Blog</a>
      <a href="index.php" class="btn btn-outline-light btn-sm">Home</a>
    </div>
  </nav>
  <div class="container mt-4">
    <div class="row justify-content-center">
      <div class="col-md-8">
        <!-- Post -->
        <article>
          <h1 class="mb-3"><?php echo $post['title']; ?></h1>
          <div class="text-muted mb-4">
            Posted on: <?php echo date('F j, Y', strtotime($post['created_at'])); ?> |
            Views: <?php echo $post['views']; ?>
          </div>
          <?php if (!empty($post['image'])): ?>
            <img src="uploads/<?php echo $post['image']; ?>" alt="<?php
                                                                  echo $post['title']; ?>" class="img-fluid mb-4 rounded">
          <?php endif; ?>
          <div class="post-content mb-4">
            <?php echo nl2br($post['content']); ?>
          </div>
          <a href="index.php" class="btn btn-primary">Back to Posts</a>
        </article>
        <!-- Comments -->
        <div class="mt-5">
          <h3>Comments</h3>

          <!-- Display comment submission message -->
          <?php if ($comment_message): ?>
            <div class="alert alert-<?php echo htmlspecialchars($comment_message_type); ?> alert-dismissible fade show" role="alert">
              <?php echo htmlspecialchars($comment_message); ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          <?php endif; ?>

          <!-- Comment Form -->
          <form method="POST" class="mb-4">
            <div class="row">
              <div class="col-md-6">
                <input type="text" name="name" class="form-control mb-2"
                  placeholder="Your Name" required>

              </div>
              <div class="col-md-6">
                <input type="email" name="email" class="form-control mb-2"
                  placeholder="Your Email" required>

              </div>
            </div><!-- row -->
            <textarea name="comment" class="form-control mb-2" rows="3"
              placeholder="Your Comment" required></textarea>
            <button type="submit" class="btn btn-primary"> Post Comment
            </button>
          </form>

          <!-- Display Approved Comments -->
          <div class="mt-4">
            <h4>Comments (<?php echo count($approved_comments); ?>)</h4>
            <?php if (empty($approved_comments)): ?>
              <p class="text-muted">No comments yet. Be the first to comment!</p>
            <?php else: ?>
              <?php foreach ($approved_comments as $comment): ?>
                <div class="card mb-3">
                  <div class="card-body">
                    <h6 class="card-title">
                      <strong><?php echo htmlspecialchars($comment['name']); ?></strong>
                      <small class="text-muted"><?php echo date('F j, Y g:i A', strtotime($comment['created_at'])); ?></small>
                    </h6>
                    <p class="card-text"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div> <!-- mt-5 -->
      </div>
    </div>
  </div>
  <footer class="bg-dark text-white text-center py-3 mt-5">
    <p class="mb-0">&copy; 2025 My Blog</p>
  </footer>
  <script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js">
  </script>
</body>

</html>
