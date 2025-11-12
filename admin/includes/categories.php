<?php
// Database connection
require_once '../../config/database.php';

// Initialize variables
$message = '';
$message_type = '';

// DELETE DATA - Handle Delete Category
if (isset($_GET['del_id'])) {
    $del_id = $_GET['del_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$del_id]);
        // Redirect with success message
        header("Location: categories.php?deleted=1");
        exit();
    } catch (PDOException $e) {
        $message = "Error deleting category: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Check if redirected after delete
if (isset($_GET['deleted'])) {
    $message = "Category deleted successfully!";
    $message_type = "success";
}

// ADD DATA - Handle Add Category
if (isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);

    // Validation
    if (empty($name)) {
        $message = "Category name is required!";
        $message_type = "danger";
    } else {
        try {
            // Prepare SQL statement
            $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            // Execute with parameters
            $stmt->execute([$name, $description]);
            // Success message
            $message = "Category added successfully!";
            $message_type = "success";
        } catch (PDOException $e) {
            // Check if it's a duplicate entry error
            if ($e->getCode() == 23000) {
                $message = "Category name '$name' already exists! Please use a different name.";
                $message_type = "danger";
            } else {
                $message = "Error adding category: " . $e->getMessage();
                $message_type = "danger";
            }
        }
    }
}
include 'header.php';
include 'sidebar.php';
?>

<!-- Main Content Column -->
<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="py-4">
        <!-- Page Title -->
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap
align-items-center pb-2 mb-3 border-bottom">
            <h1 class="h2"> <i class="bi bi-tags"></i> Categories Management </h1>
        </div>
        <!-- Success/Error Messages -->
        <div id="messageContainer">
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
        </div>
        <!-- Add Category Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Add New Category</h5>
            </div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <div class="col-md-4">
                        <label for="categoryName" class="form-label">Category Name *</label>
                        <input type="text" class="form-control" id="categoryName" name="name">
                    </div>
                    <div class="col-md-6">

                        <label for="categoryDescription" class="form-
label">Description</label>

                        <input type="text" class="form-control" id="categoryDescription" name="description">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100" name="add_category">
                            <i class="bi bi-plus-circle"></i> Add </button>
                    </div>
                </form>
            </div> <!-- card-body -->
        </div> <!-- card -->


        <!-- Categories Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">All Categories</h5>
            </div> <!-- card-header -->
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="categoriesTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Fetch all categories
                            $stmt = $pdo->query("SELECT * FROM categories ORDER BY id DESC");
                            $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

                            if (count($categories) > 0) {
                                foreach ($categories as $category) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($category['id']) . "</td>";
                                    echo "<td>" . htmlspecialchars($category['name']) . "</td>";
                                    echo "<td>" . htmlspecialchars($category['description']) . "</td>";
                                    echo "<td>" . htmlspecialchars($category['created_at']) . "</td>";
                                    echo "<td>";
                                    echo "<button class='btn btn-sm btn-warning me-1'><i class='bi bi-pencil'></i> Edit</button>";
                                    echo "<a href='categories.php?del_id=" . $category['id'] . "' class='btn btn-sm btn-danger' onclick='return confirm(\"Are you sure you want to delete this category?\");'><i class='bi bi-trash'></i> Delete</a>";
                                    echo "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' class='text-center'>No categories found</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div> <!-- table-responsive -->
            </div><!-- card-body -->
        </div> <!-- card -->
    </div> <!--py-4 -->
</main>
<?php include 'footer.php'; ?>

