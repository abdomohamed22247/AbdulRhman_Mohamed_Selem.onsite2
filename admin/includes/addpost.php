<?php
require_once '../../config/database.php';
include 'header.php';
include 'sidebar.php';

// Initialize message variables
$message = '';
$message_type = '';

// Handle POST submission (simple server-side handling)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title = $_POST['title'] ?? '';
  $content = $_POST['content'] ?? '';
  $category_id = $_POST['category_id'] ?? null;
  $status = $_POST['status'] ?? 'draft';

  // Handle image upload (validate and move)
  $image = '';
  if (!empty($_FILES['image']['name'])) {
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $origName = $_FILES['image']['name'];
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (in_array($ext, $allowed) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
      $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
      $target = __DIR__ . '/../../uploads/' . $fileName;
      if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
        $image = $fileName;
      } else {
        $message = 'Failed to move uploaded file.';
        $message_type = 'danger';
      }
    } else {
      $message = 'Invalid image file type. Allowed: jpg, jpeg, png, gif.';
      $message_type = 'danger';
    }
  }

  if (!$message) {
    $stmt = $pdo->prepare("INSERT INTO posts (title, content, image, category_id, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$title, $content, $image, $category_id, $status]);
    $message = 'Post added successfully!';
    $message_type = 'success';
    // redirect to posts list after short pause
    echo "<script>setTimeout(function(){ window.location.href = 'posts.php'; }, 800);</script>";
  }
}
?>
<!-- Main Content Column -->
<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
  <div class="py-4">
    <!-- Page Title -->

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-
items-center pb-2 mb-3 border-bottom">

      <h1 class="h2"><i class="bi bi-file-text"></i> Add New Post </h1>
      <a href="posts.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Back to Posts </a>
    </div> <!-- d-flex -->


    <!-- Add New Post Form -->
    <div class="card">
      <div class="card-header">
        <h5 class="card-title mb-0">
          <i class="bi bi-plus-circle"></i> Create New Blog Post
        </h5>
      </div>
      <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
          <div class="mb-3">
            <label class="form-label">Post Title</label>
            <input type="text" class="form-control" name="title">
          </div>
          <div class="mb-3">
            <label class="form-label">Content</label>
            <textarea class="form-control" name="content" rows="6"
              required></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Category</label>
            <select class="form-select" name="category_id" required>
              <?php
              $stmt = $pdo->prepare("SELECT * FROM categories");
              $stmt->execute();
              $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
              foreach ($categories as $category) {
                echo '<option value="' . $category['id'] . '">' . htmlspecialchars($category['name']) . '</option>';
              }
              ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
              <option value="draft">Draft</option>
              <option value="published">Published</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Featured Image</label>
            <input type="file" class="form-control" name="image">
          </div>



          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-plus-circle"></i> Create Post
          </button>
        </form>
      </div> <!-- card-body -->
    </div> <!-- card -->
  </div> <!-- py-4 -->
</main>
<?php include 'footer.php'; ?>