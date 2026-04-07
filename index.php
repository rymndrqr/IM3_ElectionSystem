<?php
require_once 'config/database.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Get statistics with real-time data
$stats = [];

// Total voters
$query = "SELECT COUNT(*) as total FROM voters";
$stmt = $db->query($query);
$stats['voters'] = $stmt->fetch()['total'];

// Total candidates
$query = "SELECT COUNT(*) as total FROM candidates";
$stmt = $db->query($query);
$stats['candidates'] = $stmt->fetch()['total'];

// Total elections
$query = "SELECT COUNT(*) as total FROM elections";
$stmt = $db->query($query);
$stats['elections'] = $stmt->fetch()['total'];

// Total votes cast (from ballots table)
$query = "SELECT COUNT(*) as total FROM ballots";
$stmt = $db->query($query);
$stats['votes_cast'] = $stmt->fetch()['total'];

// Voter turnout percentage
$turnout = ($stats['voters'] > 0) ? round(($stats['votes_cast'] / $stats['voters']) * 100, 1) : 0;

// Recent votes (last 5)
$query = "SELECT b.*, v.first_name as voter_first, v.last_name as voter_last, 
          c.first_name as cand_first, c.last_name as cand_last, c.position
          FROM ballots b
          JOIN voters v ON b.voter_id = v.id
          JOIN candidates c ON b.candidate_id = c.id
          ORDER BY b.cast_at DESC LIMIT 5";
$recentVotes = $db->query($query)->fetchAll();

// Active elections
$query = "SELECT * FROM elections WHERE status = 'active' AND end_date > NOW()";
$activeElections = $db->query($query)->fetchAll();

// Get vote counts per candidate for active election
$voteLeaderboard = [];
if(count($activeElections) > 0) {
    $query = "SELECT c.first_name, c.last_name, c.position, c.vote_count, c.party_affiliation
              FROM candidates c
              WHERE c.election_id = :election_id
              ORDER BY c.vote_count DESC LIMIT 5";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':election_id', $activeElections[0]['id']);
    $stmt->execute();
    $voteLeaderboard = $stmt->fetchAll();
}
?>

<!-- Auto-refresh every 10 seconds to show real-time updates -->
<meta http-equiv="refresh" content="10">

<div class="dashboard">
    <div class="page-header">
        <h1><i class="fas fa-chart-line"></i> Election Dashboard</h1>
        <p>Real-time election statistics and monitoring</p>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <h3>Registered Voters</h3>
                <div class="stat-number"><?php echo number_format($stats['voters']); ?></div>
                <small>Total registered</small>
            </div>
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <h3>Votes Cast</h3>
                <div class="stat-number"><?php echo number_format($stats['votes_cast']); ?></div>
                <small>Total ballots submitted</small>
            </div>
            <div class="stat-icon">
                <i class="fas fa-vote-yea"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <h3>Voter Turnout</h3>
                <div class="stat-number"><?php echo $turnout; ?>%</div>
                <small><?php echo number_format($stats['votes_cast']); ?> / <?php echo number_format($stats['voters']); ?> voted</small>
            </div>
            <div class="stat-icon">
                <i class="fas fa-chart-pie"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <h3>Total Candidates</h3>
                <div class="stat-number"><?php echo number_format($stats['candidates']); ?></div>
                <small>Running for office</small>
            </div>
            <div class="stat-icon">
                <i class="fas fa-user-tie"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <h3>Active Elections</h3>
                <div class="stat-number"><?php echo count($activeElections); ?></div>
                <small>Currently ongoing</small>
            </div>
            <div class="stat-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <h3>Total Elections</h3>
                <div class="stat-number"><?php echo number_format($stats['elections']); ?></div>
                <small>All time</small>
            </div>
            <div class="stat-icon">
                <i class="fas fa-landmark"></i>
            </div>
        </div>
    </div>

    <div class="dashboard-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
        <!-- Recent Votes Section -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-clock"></i> Recent Votes Cast
                </h2>
                <span class="badge badge-info">Real-time</span>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Voter</th>
                            <th>Voted For</th>
                            <th>Position</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($recentVotes) > 0): ?>
                            <?php foreach($recentVotes as $vote): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($vote['voter_first'] . ' ' . $vote['voter_last']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($vote['cand_first'] . ' ' . $vote['cand_last']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($vote['position']); ?></td>
                                <td>
                                    <small><?php echo date('h:i A', strtotime($vote['cast_at'])); ?></small>
                                    <br>
                                    <small style="color: #888;"><?php echo date('M d', strtotime($vote['cast_at'])); ?></small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center;">No votes cast yet</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Vote Leaderboard -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-trophy"></i> Vote Leaderboard
                </h2>
                <span class="badge badge-success">Top Candidates</span>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Candidate</th>
                            <th>Party</th>
                            <th>Position</th>
                            <th>Votes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($voteLeaderboard) > 0): ?>
                            <?php foreach($voteLeaderboard as $index => $candidate): ?>
                            <tr>
                                <td>
                                    <?php if($index == 0): ?>
                                        🥇 1st
                                    <?php elseif($index == 1): ?>
                                        🥈 2nd
                                    <?php elseif($index == 2): ?>
                                        🥉 3rd
                                    <?php else: ?>
                                        <?php echo $index + 1; ?>th
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($candidate['first_name'] . ' ' . $candidate['last_name']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($candidate['party_affiliation'] ?? 'Independent'); ?></td>
                                <td><?php echo htmlspecialchars($candidate['position']); ?></td>
                                <td>
                                    <span class="badge badge-success"><?php echo $candidate['vote_count']; ?> votes</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center;">No votes cast yet</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Active Elections -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-calendar-alt"></i> Active Elections
            </h2>
            <button class="btn btn-primary btn-sm" onclick="location.reload()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Election Title</th>
                        <th>Type</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th>Progress</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($activeElections) > 0): ?>
                        <?php foreach($activeElections as $election): ?>
                        <?php
                        // Calculate progress
                        $now = new DateTime();
                        $start = new DateTime($election['start_date']);
                        $end = new DateTime($election['end_date']);
                        $total = $start->diff($end)->days;
                        $elapsed = $start->diff($now)->days;
                        $progress = ($total > 0) ? round(($elapsed / $total) * 100) : 0;
                        $progress = min(100, max(0, $progress));
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($election['title']); ?></strong></td>
                            <td><?php echo htmlspecialchars($election['election_type']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($election['start_date'])); ?></td>
                            <td><?php echo date('M d, Y', strtotime($election['end_date'])); ?></td>
                            <td><span class="badge badge-success">Active</span></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="flex: 1; background: #e2e8f0; border-radius: 10px; height: 8px;">
                                        <div style="width: <?php echo $progress; ?>%; background: #4361ee; height: 8px; border-radius: 10px;"></div>
                                    </div>
                                    <span style="font-size: 0.75rem;"><?php echo $progress; ?>%</span>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center;">No active elections at this time</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.dashboard {
    animation: fadeIn 0.5s;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.page-header {
    margin-bottom: 2rem;
}

.page-header h1 {
    font-size: 1.8rem;
    color: #2d3748;
    margin-bottom: 0.5rem;
}

.page-header p {
    color: #718096;
}

.stat-card {
    transition: all 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);
}

.data-table td, .data-table th {
    padding: 0.75rem;
}

.badge-info {
    background: rgba(67, 97, 238, 0.1);
    color: #4361ee;
}

/* Real-time indicator */
.real-time-badge {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.6; }
    100% { opacity: 1; }
}
</style>

<?php include 'includes/footer.php'; ?>