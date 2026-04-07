<?php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Handle POST request for adding/updating
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add') {
        $query = "INSERT INTO elections (title, description, start_date, end_date, status) 
                  VALUES (:title, :description, :start_date, :end_date, :status)";
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(':title', $_POST['title']);
        $stmt->bindParam(':description', $_POST['description']);
        $stmt->bindParam(':start_date', $_POST['start_date']);
        $stmt->bindParam(':end_date', $_POST['end_date']);
        $stmt->bindParam(':status', $_POST['status']);
        
        if ($stmt->execute()) {
            header("Location: elections.php?success=Election created successfully");
        } else {
            header("Location: elections.php?error=Failed to create election");
        }
        exit;
    }
    
    if ($action == 'edit') {
        $query = "UPDATE elections SET title = :title, description = :description, 
                  start_date = :start_date, end_date = :end_date, status = :status 
                  WHERE id = :id";
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(':title', $_POST['title']);
        $stmt->bindParam(':description', $_POST['description']);
        $stmt->bindParam(':start_date', $_POST['start_date']);
        $stmt->bindParam(':end_date', $_POST['end_date']);
        $stmt->bindParam(':status', $_POST['status']);
        $stmt->bindParam(':id', $_POST['id']);
        
        if ($stmt->execute()) {
            header("Location: elections.php?success=Election updated successfully");
        } else {
            header("Location: elections.php?error=Failed to update election");
        }
        exit;
    }
}

// Handle GET request for editing (show edit form)
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['action']) && $_GET['action'] == 'edit') {
    $id = $_GET['id'];
    $query = "SELECT * FROM elections WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $election = $stmt->fetch();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Edit Election</title>
        <link rel="stylesheet" href="css/style.css">
    </head>
    <body>
        <div class="container">
            <div class="card">
                <div class="card-header">
                    <h2>Edit Election</h2>
                    <a href="elections.php" class="btn">Back</a>
                </div>
                <form action="process_election.php" method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?php echo $election['id']; ?>">
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($election['title']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control"><?php echo htmlspecialchars($election['description']); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="datetime-local" name="start_date" class="form-control" value="<?php echo date('Y-m-d\TH:i', strtotime($election['start_date'])); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="datetime-local" name="end_date" class="form-control" value="<?php echo date('Y-m-d\TH:i', strtotime($election['end_date'])); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="upcoming" <?php echo $election['status'] == 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                            <option value="active" <?php echo $election['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="completed" <?php echo $election['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Update Election</button>
                </form>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Handle DELETE request
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['action']) && $_GET['action'] == 'delete') {
    $id = $_GET['id'];
    $query = "DELETE FROM elections WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    
    if ($stmt->execute()) {
        header("Location: elections.php?success=Election deleted successfully");
    } else {
        header("Location: elections.php?error=Failed to delete election");
    }
    exit;
}
?>