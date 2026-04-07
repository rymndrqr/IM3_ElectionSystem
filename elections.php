<?php
require_once 'config/database.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Fetch all elections
$query = "SELECT * FROM elections ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$elections = $stmt->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Manage Elections</h2>
        <button class="btn btn-primary" onclick="openModal('addElectionModal')">+ Create Election</button>
    </div>
    
    <div class="table-container">
        <table>
            <thead>
                <tr><th>Title</th><th>Start Date</th><th>End Date</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach($elections as $election): ?>
                <tr>
                    <td><?php echo htmlspecialchars($election['title']); ?></td>
                    <td><?php echo date('M d, Y H:i', strtotime($election['start_date'])); ?></td>
                    <td><?php echo date('M d, Y H:i', strtotime($election['end_date'])); ?></td>
                    <td>
                        <span class="badge badge-<?php echo $election['status']; ?>">
                            <?php echo ucfirst($election['status']); ?>
                        </span>
                    </td>
                    <td>
                        <button class="btn btn-warning" onclick="editElection(<?php echo $election['id']; ?>)">Edit</button>
                        <button class="btn btn-danger" onclick="deleteElection(<?php echo $election['id']; ?>)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Election Modal -->
<div id="addElectionModal" class="modal">
    <div class="modal-content">
        <h2>Create New Election</h2>
        <form action="process_election.php" method="POST">
            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control"></textarea>
            </div>
            <div class="form-group">
                <label>Start Date</label>
                <input type="datetime-local" name="start_date" class="form-control" required>
            </div>
            <div class="form-group">
                <label>End Date</label>
                <input type="datetime-local" name="end_date" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="upcoming">Upcoming</option>
                    <option value="active">Active</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
            <button type="submit" name="action" value="add" class="btn btn-primary">Create Election</button>
            <button type="button" class="btn" onclick="closeModal('addElectionModal')">Cancel</button>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).style.display = 'block'; }
function closeModal(id) { document.getElementById(id).style.display = 'none'; }
function editElection(id) { window.location.href = `process_election.php?action=edit&id=${id}`; }
function deleteElection(id) { if(confirm('Are you sure?')) window.location.href = `process_election.php?action=delete&id=${id}`; }
</script>

<?php include 'includes/footer.php'; ?>