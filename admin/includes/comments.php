<?php
// admin/includes/comments.php
// Functional comments management: lists comments, handles approve/reject/delete actions

// Start session early for flash messages (must be before output)
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

include 'header.php';
include 'sidebar.php';
// database.php lives at project root /config/database.php; from admin/includes it's two levels up
require_once __DIR__ . '/../../config/database.php';

// Initialize flash/message variables
$message = '';
$message_type = 'info'; // bootstrap alert type: success, danger, warning, info

// Check for flash messages from session (set after redirect)
if (isset($_SESSION['flash_message'])) {
  $message = $_SESSION['flash_message'];
  $message_type = $_SESSION['flash_message_type'] ?? 'info';
  // Clear flash message after reading
  unset($_SESSION['flash_message']);
  unset($_SESSION['flash_message_type']);
}

// Handle actions: approve, reject, delete (PRG pattern)
if (isset($_GET['action']) && isset($_GET['id'])) {
  $action = $_GET['action'];
  $id = (int) $_GET['id'];

  if ($id > 0) {
    try {
      if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE comments SET status = 'approved' WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $_SESSION['flash_message'] = 'Comment approved.';
        $_SESSION['flash_message_type'] = 'success';
      } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE comments SET status = 'rejected' WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $_SESSION['flash_message'] = 'Comment rejected.';
        $_SESSION['flash_message_type'] = 'warning';
      } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM comments WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $_SESSION['flash_message'] = 'Comment deleted.';
        $_SESSION['flash_message_type'] = 'danger';
      }
    } catch (PDOException $e) {
      $_SESSION['flash_message'] = 'Database error: ' . $e->getMessage();
      $_SESSION['flash_message_type'] = 'danger';
    }
  } else {
    $_SESSION['flash_message'] = 'Invalid comment ID.';
    $_SESSION['flash_message_type'] = 'danger';
  }

  // Redirect to avoid action re-submission (Post/Redirect/Get)
  header('Location: comments.php');
  exit();
}

// Fetch comments
try {
  $stmt = $pdo->query("SELECT * FROM comments ORDER BY created_at DESC");
  $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $comments = [];
  $message = 'Failed to load comments: ' . $e->getMessage();
  $message_type = 'danger';
}

// Get counts (using separate queries keeps SQL simple)
$total_comments = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
$pending_comments = $pdo->query("SELECT COUNT(*) FROM comments WHERE status = 'pending'")->fetchColumn();
$approved_comments = $pdo->query("SELECT COUNT(*) FROM comments WHERE status = 'approved'")->fetchColumn();
$rejected_comments = $pdo->query("SELECT COUNT(*) FROM comments WHERE status = 'rejected'")->fetchColumn();
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
  <div class="py-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
      <h1 class="h2"><i class="bi bi-chat-dots"></i> Comments Management</h1>
    </div>

    <!-- Display message -->
    <?php if ($message): ?>
      <div class="alert alert-<?php echo htmlspecialchars($message_type); ?> alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <!-- Comments Table -->
    <div class="card">
      <div class="card-header">
        <h5 class="card-title mb-0">All Comments</h5>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-striped table-hover">
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Comment</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($comments)): ?>
                <tr>
                  <td colspan="6" class="text-center">No comments found.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($comments as $comment): ?>
                  <tr>
                    <td><?php echo (int) $comment['id']; ?></td>
                    <td><?php echo htmlspecialchars($comment['name']); ?></td>
                    <td><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></td>
                    <td>
                      <?php if ($comment['status'] === 'approved'): ?>
                        <span class="badge bg-success">Approved</span>
                      <?php elseif ($comment['status'] === 'pending'): ?>
                        <span class="badge bg-warning">Pending</span>
                      <?php else: ?>
                        <span class="badge bg-danger">Rejected</span>
                      <?php endif; ?>
                    </td>
                    <td><?php echo date('M j, Y', strtotime($comment['created_at'])); ?></td>
                    <td>
                      <?php if ($comment['status'] !== 'approved'): ?>
                        <a href="comments.php?action=approve&id=<?php echo (int) $comment['id']; ?>" class="btn btn-sm btn-success">
                          <i class="bi bi-check"></i> Approve
                        </a>
                      <?php endif; ?>
                      <?php if ($comment['status'] !== 'rejected'): ?>
                        <a href="comments.php?action=reject&id=<?php echo (int) $comment['id']; ?>" class="btn btn-sm btn-warning">
                          <i class="bi bi-x"></i> Reject
                        </a>
                      <?php endif; ?>
                      <a href="comments.php?action=delete&id=<?php echo (int) $comment['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this comment?');">
                        <i class="bi bi-trash"></i> Delete
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mt-4">
      <div class="col-md-3">
        <div class="card text-white bg-primary">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div>
                <h4><?php echo (int) $total_comments; ?></h4>
                <p class="mb-0">Total Comments</p>
              </div>
              <div class="align-self-center">
                <i class="bi bi-chat-dots fs-1"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-dark bg-warning">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div>
                <h4><?php echo (int) $pending_comments; ?></h4>
                <p class="mb-0">Pending</p>
              </div>
              <div class="align-self-center">
                <i class="bi bi-clock fs-1"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-white bg-success">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div>
                <h4><?php echo (int) $approved_comments; ?></h4>
                <p class="mb-0">Approved</p>
              </div>
              <div class="align-self-center">
                <i class="bi bi-check-circle fs-1"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-white bg-danger">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div>
                <h4><?php echo (int) $rejected_comments; ?></h4>
                <p class="mb-0">Rejected</p>
              </div>
              <div class="align-self-center">
                <i class="bi bi-x-circle fs-1"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include 'footer.php'; ?>
