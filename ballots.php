<?php
require_once 'config/database.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Show success/error messages
if(isset($_GET['success'])) {
    echo '<div class="alert alert-success" style="background: #c6f6d5; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; border-left: 4px solid #06d6a0;">
            <i class="fas fa-check-circle"></i> ' . htmlspecialchars($_GET['success']) . '
          </div>';
}
if(isset($_GET['error'])) {
    echo '<div class="alert alert-error" style="background: #fed7d7; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; border-left: 4px solid #ef476f;">
            <i class="fas fa-exclamation-circle"></i> ' . htmlspecialchars($_GET['error']) . '
          </div>';
}

// Get current election
$currentElection = $db->query("SELECT * FROM elections WHERE status = 'active' LIMIT 1")->fetch();

// Fetch candidates for current election
$candidates = [];
if($currentElection) {
    $query = "SELECT * FROM candidates WHERE election_id = :election_id AND status = 'active' ORDER BY position, candidate_number";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':election_id', $currentElection['id']);
    $stmt->execute();
    $candidates = $stmt->fetchAll();
}

// Group candidates by position
$candidatesByPosition = [];
foreach($candidates as $candidate) {
    $candidatesByPosition[$candidate['position']][] = $candidate;
}

// Fetch voters who haven't voted yet
$availableVoters = $db->query("SELECT id, first_name, last_name, voter_id FROM voters WHERE has_voted = 0 AND is_active = 1")->fetchAll();

// Get vote count
$totalVotes = $db->query("SELECT COUNT(*) as total FROM ballots")->fetch()['total'];
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <i class="fas fa-ballot"></i> Cast Your Vote
        </h2>
        <div>
            <span class="badge badge-info">Total Votes Cast: <?php echo $totalVotes; ?></span>
        </div>
    </div>
    
    <?php if($currentElection): ?>
        <div class="card-body">
            <div style="background: #ebf8ff; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                <strong><i class="fas fa-info-circle"></i> Election Details:</strong><br>
                <?php echo htmlspecialchars($currentElection['title']); ?> - 
                Ends on <?php echo date('F d, Y g:i A', strtotime($currentElection['end_date'])); ?>
            </div>
            
            <?php if(count($availableVoters) > 0): ?>
                <form id="votingForm" action="process_ballot.php" method="POST" onsubmit="return confirm('Are you sure you want to cast your vote? This action cannot be undone!')">
                    <input type="hidden" name="action" value="cast">
                    <input type="hidden" name="election_id" value="<?php echo $currentElection['id']; ?>">
                    
                    <div class="form-group">
                        <label>Select Your Name *</label>
                        <select name="voter_id" class="form-control" required>
                            <option value="">-- Choose your name --</option>
                            <?php foreach($availableVoters as $voter): ?>
                                <option value="<?php echo $voter['id']; ?>">
                                    <?php echo htmlspecialchars($voter['first_name'] . ' ' . $voter['last_name']); ?> (ID: <?php echo $voter['voter_id']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php foreach($candidatesByPosition as $position => $positionCandidates): ?>
                    <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem; margin-bottom: 1rem;">
                        <h3 style="margin-bottom: 1rem; color: #2d3748;">
                            <i class="fas fa-user-check"></i> <?php echo htmlspecialchars($position); ?>
                        </h3>
                        <div class="form-group">
                            <label>Select your candidate *</label>
                            <select name="candidate_<?php echo str_replace(' ', '_', $position); ?>" class="form-control" required>
                                <option value="">-- Choose candidate --</option>
                                <?php foreach($positionCandidates as $candidate): ?>
                                    <option value="<?php echo $candidate['id']; ?>">
                                        #<?php echo $candidate['candidate_number']; ?> - 
                                        <?php echo htmlspecialchars($candidate['first_name'] . ' ' . $candidate['last_name']); ?> 
                                        (<?php echo htmlspecialchars($candidate['party_affiliation'] ?? 'Independent'); ?>)
                                        - "<?php echo htmlspecialchars($candidate['campaign_slogan'] ?? 'Vote wisely'); ?>"
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <div class="form-group">
                        <label>Voting Method</label>
                        <select name="voting_method" class="form-control">
                            <option value="online">Online Voting</option>
                            <option value="in_person">In Person</option>
                            <option value="early">Early Voting</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">
                        <i class="fas fa-check-circle"></i> Submit Your Vote
                    </button>
                </form>
            <?php else: ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> All voters have already cast their votes!
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="card-body">
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i> No active election at this time.
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Recent Ballots -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <i class="fas fa-history"></i> Recent Ballots
        </h2>
        <a href="dashboard.php" class="btn btn-primary btn-sm">View Dashboard <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Ballot #</th>
                    <th>Voter Name</th>
                    <th>Candidate Voted</th>
                    <th>Position</th>
                    <th>Voting Method</th>
                    <th>Date Cast</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $ballotQuery = "SELECT b.*, v.first_name as voter_first, v.last_name as voter_last, 
                               c.first_name as cand_first, c.last_name as cand_last, c.position
                               FROM ballots b
                               JOIN voters v ON b.voter_id = v.id
                               JOIN candidates c ON b.candidate_id = c.id
                               ORDER BY b.cast_at DESC LIMIT 10";
                $ballots = $db->query($ballotQuery)->fetchAll();
                foreach($ballots as $ballot):
                ?>
                <tr>
                    <td><code><?php echo $ballot['ballot_number']; ?></code></td>
                    <td><?php echo htmlspecialchars($ballot['voter_first'] . ' ' . $ballot['voter_last']); ?></td>
                    <td><strong><?php echo htmlspecialchars($ballot['cand_first'] . ' ' . $ballot['cand_last']); ?></strong></td>
                    <td><?php echo htmlspecialchars($ballot['position']); ?></td>
                    <td><?php echo ucfirst($ballot['voting_method']); ?></td>
                    <td><?php echo date('M d, Y g:i A', strtotime($ballot['cast_at'])); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Auto-hide alerts after 5 seconds
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    });
}, 5000);
</script>

<?php include 'includes/footer.php'; ?>