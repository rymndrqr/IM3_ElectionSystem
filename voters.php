<?php
require_once 'config/database.php';
include 'includes/header.php';

// Show flash messages from URL params (minimal, no session needed)
if (isset($_GET['success'])) {
    echo '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
}
if (isset($_GET['error'])) {
    echo '<div class="alert alert-danger">' . htmlspecialchars($_GET['error']) . '</div>';
}

$database = new Database();
$db = $database->getConnection();

// Fetch all voters with concatenated name for display
$query = "SELECT id, voter_id, email, phone, has_voted,
         CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) AS full_name,
         date_of_birth, gender, registered_at 
         FROM voters ORDER BY registered_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$voters = $stmt->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Manage Voters</h2>
        <button class="btn btn-primary" onclick="openModal('addVoterModal')">+ Add Voter</button>
    </div>
    
    <div class="table-container">
        <table>
            <thead>
                <tr><th>Voter ID</th><th>Full Name</th><th>Email</th><th>Phone</th><th>Has Voted</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach($voters as $voter): ?>
                <tr>
                    <td><?php echo htmlspecialchars($voter['voter_id']); ?></td>
                    <td><?php echo htmlspecialchars($voter['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($voter['email']); ?></td>
                    <td><?php echo htmlspecialchars($voter['phone']); ?></td>
                    <td><?php echo $voter['has_voted'] ? '✓ Yes' : '✗ No'; ?></td>
                    <td>
                        <button class="btn btn-warning" onclick="editVoter(<?php echo $voter['id']; ?>)">Edit</button>
                        <button class="btn btn-danger" onclick="deleteVoter(<?php echo $voter['id']; ?>)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Voter Modal -->
<div id="addVoterModal" class="modal">
    <div class="modal-content">
        <h2>Add New Voter</h2>
        <form id="addVoterForm" action="process_voter.php" method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label>Middle Name</label>
                <input type="text" name="middle_name" class="form-control">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" class="form-control">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Date of Birth *</label>
                    <input type="date" name="date_of_birth" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Gender *</label>
                    <select name="gender" class="form-control" required>
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Precinct Number</label>
                    <input type="text" name="precinct_number" class="form-control">
                </div>
                <div class="form-group">
                    <label>City</label>
                    <input type="text" name="city" class="form-control">
                </div>
            </div>
            <div class="form-group">
                <label>Address</label>
                <textarea name="address" class="form-control" rows="2" placeholder="Full address, province, zip code..."></textarea>
            </div>
            <button type="submit" name="action" value="add" class="btn btn-primary">Save Voter</button>
            <button type="button" class="btn" onclick="closeModal('addVoterModal')">Cancel</button>
        </form>
    </div>
</div>

<!-- Edit Voter Modal -->
<div id="editVoterModal" class="modal">
    <div class="modal-content">
        <h2>Edit Voter</h2>
        <form id="editVoterForm" action="process_voter.php" method="POST">
            <input type="hidden" id="edit_id" name="id">
            <div class="form-row">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" id="edit_first_name" name="first_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" id="edit_last_name" name="last_name" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label>Middle Name</label>
                <input type="text" id="edit_middle_name" name="middle_name" class="form-control">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" id="edit_email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" id="edit_phone" name="phone" class="form-control">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Date of Birth *</label>
                    <input type="date" id="edit_date_of_birth" name="date_of_birth" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Gender *</label>
                    <select id="edit_gender" name="gender" class="form-control" required>
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Precinct Number</label>
                    <input type="text" id="edit_precinct_number" name="precinct_number" class="form-control">
                </div>
                <div class="form-group">
                    <label>City</label>
                    <input type="text" id="edit_city" name="city" class="form-control">
                </div>
            </div>
            <div class="form-group">
                <label>Address</label>
                <textarea id="edit_address" name="address" class="form-control" rows="2"></textarea>
            </div>
            <button type="submit" name="action" value="edit" class="btn btn-primary">Update Voter</button>
            <button type="button" class="btn" onclick="closeModal('editVoterModal')">Cancel</button>
        </form>
    </div>
</div>

<script>
function openModal(id) { 
    document.getElementById(id).style.display = 'flex'; 
}
function closeModal(id) { 
    document.getElementById(id).style.display = 'none'; 
}
function editVoter(id) {
    fetch(`process_voter.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if(data.id) {
                document.getElementById('edit_id').value = data.id;
                document.getElementById('edit_first_name').value = data.first_name || '';
                document.getElementById('edit_last_name').value = data.last_name || '';
                document.getElementById('edit_middle_name').value = data.middle_name || '';
                document.getElementById('edit_email').value = data.email || '';
                document.getElementById('edit_phone').value = data.phone || '';
                document.getElementById('edit_date_of_birth').value = data.date_of_birth || '';
                document.getElementById('edit_gender').value = data.gender || '';
                document.getElementById('edit_precinct_number').value = data.precinct_number || '';
                document.getElementById('edit_city').value = data.city || '';
                document.getElementById('edit_address').value = data.address || '';
                openModal('editVoterModal');
            }
        })
        .catch(error => console.error('Error:', error));
}
function deleteVoter(id) { 
    if(confirm('Are you sure you want to delete this voter?')) { 
        window.location.href = `process_voter.php?action=delete&id=${id}`; 
    } 
}

// Close modals on outside click
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>

<?php include 'includes/footer.php'; ?>

