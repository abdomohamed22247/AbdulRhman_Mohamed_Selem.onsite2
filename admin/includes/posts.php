<?php
// Database connection
require_once '../../config/database.php';
include 'header.php';
include 'sidebar.php';
// Initialize variables
$message = '';
$message_type = '';

// DELETE POST - handle delete requests
if (isset($_GET['del_id'])) {
  $del_id = (int) $_GET['del_id'];
  try {
    // Try to fetch image filename to remove file from uploads
    $stmt = $pdo->prepare("SELECT image FROM posts WHERE id = ?");
    $stmt->execute([$del_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row['image'])) {
      $imgPath = __DIR__ . '/../../uploads/' . $row['image'];
      if (file_exists($imgPath)) {
        @unlink($imgPath);
      }
    }

    // Delete the post row
    $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
    $stmt->execute([$del_id]);

    // Redirect with success flag
    header("Location: posts.php?deleted=1");
    exit();
  } catch (PDOException $e) {
    $message = "Error deleting post: " . $e->getMessage();
    $message_type = "danger";
  }
}

// Show success message if deleted
if (isset($_GET['deleted'])) {
  $message = "Post deleted successfully!";
  $message_type = "success";
}
?>
<!-- Main Content Column -->
<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
  <div class="py-4">
    <!-- Page Title -->
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap
align-items-center pb-2 mb-3 border-bottom">
      <h1 class="h2"> <i class="bi bi-file-text"></i> Posts Management </h1>
      <!-- Add New Post Button -->
      <a href="addpost.php" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Add New Post
      </a>
    </div> <!-- d-flex -->
  </div> <!-- py-4 -->


  <!-- Posts Table -->
  <div class="card">
    <div class="card-header">
      <h5 class="card-title mb-0">All Posts</h5>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-striped table-hover">
          <thead>
            <tr>
              <th>ID</th>
              <th>Title</th>
              <th>Category</th>
              <th>Author</th>
              <th>Status</th>
              <th>Views</th>
              <th>Created</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
            // Fetch posts with optional category name
            $stmt = $pdo->query("SELECT p.*, c.name AS category_name FROM posts p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
            $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($posts) > 0) {
                foreach ($posts as $post) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($post['id']) . '</td>';
                    echo '<td><strong>' . htmlspecialchars($post['title']) . '</strong></td>';
                    echo '<td>' . htmlspecialchars($post['category_name']) . '</td>';
                    echo '<td>' . htmlspecialchars($post['author'] ?? 'admin') . '</td>';
                    echo '<td>' . (
                        ($post['status'] === 'published') ? '<span class="badge bg-success">Published</span>' : '<span class="badge bg-secondary">Draft</span>'
                    ) . '</td>';
                    echo '<td>' . htmlspecialchars($post['views']) . '</td>';
                    echo '<td>' . htmlspecialchars($post['created_at']) . '</td>';
                    echo '<td>';
                    echo '<a href="editpost.php?id=' . urlencode($post['id']) . '" class="btn btn-sm btn-primary"><i class="bi bi-pencil"></i> Edit</a> ';
                    echo '<a href="posts.php?del_id=' . urlencode($post['id']) . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Are you sure you want to delete this post?\');"><i class="bi bi-trash"></i> Delete</a>';
                    echo '</td>';
                    echo '</tr>';
                }
            } else {
                echo '<tr><td colspan="8" class="text-center">No posts found</td></tr>';
            }
            ?>
          </tbody>
        </table>
      </div> <!-- table-responsive -->
    </div> <!-- card-body -->
  </div> <!-- card -->

</main>
<?php include 'footer.php'; ?>
