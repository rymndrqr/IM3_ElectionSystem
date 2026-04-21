<?php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'cast') {
    try {
        $db->beginTransaction();
        
        $voter_id = $_POST['voter_id'];
        $election_id = $_POST['election_id'];
        $voting_method = $_POST['voting_method'];
        $ip_address = $_SERVER['REMOTE_ADDR'];
        
        // Get all positions from POST data
        $positions_voted = [];
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'candidate_') === 0 && !empty($value)) {
                $position = str_replace('candidate_', '', $key);
                $position = str_replace('_', ' ', $position);
                $positions_voted[$position] = $value;
            }
        }
        
        if (empty($positions_voted)) {
            throw new Exception("No candidates selected. Please vote for at least one position.");
        }

        // Optional session/reference number for success message only
        $vote_reference = 'BALL' . strtoupper(bin2hex(random_bytes(5)));
        
        // Cast vote for each position
        foreach ($positions_voted as $position => $candidate_id) {
            // Check if already voted for this position
            $checkQuery = "SELECT COUNT(*) FROM ballots 
                           WHERE voter_id = :voter_id AND election_id = :election_id AND position_voted = :position";
            $checkStmt = $db->prepare($checkQuery);
            $checkStmt->bindParam(':voter_id', $voter_id);
            $checkStmt->bindParam(':election_id', $election_id);
            $checkStmt->bindParam(':position', $position);
            $checkStmt->execute();
            
            if ($checkStmt->fetchColumn() > 0) {
                throw new Exception("You have already voted for the position: $position");
            }

            // Generate a unique ballot number for EACH row
            do {
                $ballot_number = 'BALL' . strtoupper(bin2hex(random_bytes(6)));

                $existsQuery = "SELECT COUNT(*) FROM ballots WHERE ballot_number = :ballot_number";
                $existsStmt = $db->prepare($existsQuery);
                $existsStmt->bindParam(':ballot_number', $ballot_number);
                $existsStmt->execute();
            } while ($existsStmt->fetchColumn() > 0);
            
            // Insert ballot
            $query = "INSERT INTO ballots (ballot_number, voter_id, election_id, candidate_id, position_voted, voting_method, ip_address) 
                      VALUES (:ballot_number, :voter_id, :election_id, :candidate_id, :position, :voting_method, :ip_address)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':ballot_number', $ballot_number);
            $stmt->bindParam(':voter_id', $voter_id);
            $stmt->bindParam(':election_id', $election_id);
            $stmt->bindParam(':candidate_id', $candidate_id);
            $stmt->bindParam(':position', $position);
            $stmt->bindParam(':voting_method', $voting_method);
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->execute();
            
            // Update candidate vote count
            $updateCandidate = "UPDATE candidates SET vote_count = vote_count + 1 WHERE id = :id";
            $candidateStmt = $db->prepare($updateCandidate);
            $candidateStmt->bindParam(':id', $candidate_id);
            $candidateStmt->execute();
        }
        
        // Update voter's has_voted status
        $updateVoter = "UPDATE voters SET has_voted = 1 WHERE id = :id";
        $voterStmt = $db->prepare($updateVoter);
        $voterStmt->bindParam(':id', $voter_id);
        $voterStmt->execute();
        
        $db->commit();
        
        header("Location: ballots.php?success=" . urlencode("Vote cast successfully! Reference #: $vote_reference"));
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        header("Location: ballots.php?error=" . urlencode($e->getMessage()));
    }
    exit;
}

// Handle GET request for fetching candidates (AJAX)
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['action']) && $_GET['action'] == 'get_candidates') {
    $election_id = $_GET['election_id'];
    $query = "SELECT id, candidate_number, first_name, last_name, party_affiliation, position, campaign_slogan 
              FROM candidates 
              WHERE election_id = :election_id AND status = 'active'
              ORDER BY position, candidate_number";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':election_id', $election_id);
    $stmt->execute();
    $candidates = $stmt->fetchAll();
    header('Content-Type: application/json');
    echo json_encode($candidates);
    exit;
}
?>