<?php
require_once 'config/database.php';
include 'includes/header.php';

// Show flash messages (same as voters)
if (isset($_GET['success'])) {
    echo '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
}
if (isset($_GET['error'])) {
    echo '<div class="alert alert-danger">' . htmlspecialchars($_GET['error']) . '</div>';
}

$database = new Database();
$db = $database->getConnection();

// Fetch all candidates with election info
$query = "SELECT c.*, e.title as election_title 
          FROM candidates c 
          LEFT JOIN elections e ON c.election_id = e.id 
          ORDER BY c.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$candidates = $stmt->fetchAll();

// Fetch elections for dropdown
$elections = $db->query("SELECT id, title FROM elections")->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Manage Candidates</h2>
        <button class="btn btn-primary" onclick="openModal('addCandidateModal')">+ Add Candidate</button>
    </div>
    
    <div class="table-container">
        <table id="candidatesTable">
            <thead>
                <tr>
                    <th>Candidate #</th>
                    <th>Full Name</th>
                    <th>Party Affiliation</th>
                    <th>Position</th>
                    <th>Election</th>
                    <th>Campaign Slogan</th>
                    <th>Votes</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($candidates as $candidate): ?>
                <tr>
                    <td><?php echo htmlspecialchars($candidate['candidate_number']); ?></td>
                    <td>
                        <?php echo htmlspecialchars($candidate['first_name'] . ' ' . ($candidate['middle_name'] ? $candidate['middle_name'] . ' ' : '') . $candidate['last_name']); ?>
                        <br>
                        <small style="color: #888;"><?php echo htmlspecialchars(substr($candidate['biography'] ?? 'No bio', 0, 40)); ?>...</small>
                    </td>
                    <td><?php echo htmlspecialchars($candidate['party_affiliation'] ?? 'Independent'); ?></td>
                    <td><?php echo htmlspecialchars($candidate['position']); ?></td>
                    <td><?php echo htmlspecialchars($candidate['election_title']); ?></td>
                    <td><em style="font-size: 0.85rem;">"<?php echo htmlspecialchars($candidate['campaign_slogan'] ?? 'Vote wisely'); ?>"</em></td>
                    <td>
                        <span class="badge badge-success"><?php echo $candidate['vote_count']; ?> votes</span>
                    </td>
                    <td>
                        <?php
                        $statusClass = '';
                        if($candidate['status'] == 'active') $statusClass = 'badge-success';
                        elseif($candidate['status'] == 'disqualified') $statusClass = 'badge-danger';
                        else $statusClass = 'badge-warning';
                        ?>
                        <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($candidate['status']); ?></span>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn btn-warning btn-sm" onclick="editCandidate(<?php echo $candidate['id']; ?>)">Edit</button>
                            <button class="btn btn-danger btn-sm" onclick="deleteCandidate(<?php echo $candidate['id']; ?>)">Delete</button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Candidate Modal -->
<div id="addCandidateModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add New Candidate</h3>
            <button class="close-btn" onclick="closeModal('addCandidateModal')">&times;</button>
        </div>
        <form action="process_candidate.php" method="POST">
            <div class="modal-body">
                <div class="form-group">
                    <label>Select Election *</label>
                    <select name="election_id" class="form-control" required>
                        <option value="">Select Election</option>
                        <?php foreach($elections as $election): ?>
                            <option value="<?php echo $election['id']; ?>"><?php echo htmlspecialchars($election['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Candidate Number *</label>
                        <input type="number" name="candidate_number" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Position *</label>
                        <input type="text" name="position" class="form-control" required>
                    </div>
                </div>
                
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
                
                <div class="form-group">
                    <label>Party Affiliation</label>
                    <input type="text" name="party_affiliation" class="form-control" placeholder="e.g., Independent, Student Party">
                </div>
                
                <div class="form-group">
                    <label>Campaign Slogan</label>
                    <input type="text" name="campaign_slogan" class="form-control" placeholder="e.g., 'Vote for Change!'">
                </div>
                
                <div class="form-group">
                    <label>Biography</label>
                    <textarea name="biography" class="form-control" rows="3" placeholder="Brief background of the candidate..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('addCandidateModal')">Cancel</button>
                <button type="submit" name="action" value="add" class="btn btn-primary">Save Candidate</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Candidate Modal -->
<div id="editCandidateModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit Candidate</h3>
            <button class="close-btn" onclick="closeModal('editCandidateModal')">&times;</button>
        </div>
        <form id="editForm" action="process_candidate.php" method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-body">
                <div class="form-group">
                    <label>Select Election *</label>
                    <select name="election_id" id="edit_election_id" class="form-control" required>
                        <option value="">Select Election</option>
                        <?php foreach($elections as $election): ?>
                            <option value="<?php echo $election['id']; ?>"><?php echo htmlspecialchars($election['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Candidate Number *</label>
                        <input type="number" name="candidate_number" id="edit_candidate_number" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Position *</label>
                        <input type="text" name="position" id="edit_position" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>First Name *</label>
                        <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name *</label>
                        <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Middle Name</label>
                    <input type="text" name="middle_name" id="edit_middle_name" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Party Affiliation</label>
                    <input type="text" name="party_affiliation" id="edit_party_affiliation" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Campaign Slogan</label>
                    <input type="text" name="campaign_slogan" id="edit_campaign_slogan" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="active">Active</option>
                        <option value="disqualified">Disqualified</option>
                        <option value="withdrawn">Withdrawn</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Biography</label>
                    <textarea name="biography" id="edit_biography" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('editCandidateModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Candidate</button>
            </div>
        </form>
    </div>
</div>

<style>
.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 1.5rem;
    border-bottom: 1px solid #e2e8f0;
    background: #f7fafc;
}

.modal-header h3 {
    margin: 0;
    font-size: 1.2rem;
}

.close-btn {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #a0aec0;
}

.close-btn:hover {
    color: #ef476f;
}

.modal-body {
    padding: 1.5rem;
    max-height: 60vh;
    overflow-y: auto;
}

.modal-footer {
    padding: 1rem 1.5rem;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    background: #f7fafc;
}

.btn-sm {
    padding: 4px 10px;
    font-size: 0.75rem;
}

.action-buttons {
    display: flex;
    gap: 6px;
}
</style>

<script>
function openModal(id) { 
    document.getElementById(id).style.display = 'flex'; 
}

function closeModal(id) { 
    document.getElementById(id).style.display = 'none'; 
}

function editCandidate(id) {
    // Fetch candidate data via AJAX
    fetch(`process_candidate.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_election_id').value = data.election_id;
            document.getElementById('edit_candidate_number').value = data.candidate_number;
            document.getElementById('edit_position').value = data.position;
            document.getElementById('edit_first_name').value = data.first_name;
            document.getElementById('edit_last_name').value = data.last_name;
            document.getElementById('edit_middle_name').value = data.middle_name || '';
            document.getElementById('edit_party_affiliation').value = data.party_affiliation || '';
            document.getElementById('edit_campaign_slogan').value = data.campaign_slogan || '';
            document.getElementById('edit_status').value = data.status;
            document.getElementById('edit_biography').value = data.biography || '';
            openModal('editCandidateModal');
        });
}

function deleteCandidate(id) {
    if(confirm('Are you sure you want to delete this candidate?')) {
        window.location.href = `process_candidate.php?action=delete&id=${id}`;
    }
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>

<?php include 'includes/footer.php'; ?>