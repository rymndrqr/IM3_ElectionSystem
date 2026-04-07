<?php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Handle GET request for fetching single candidate (AJAX)
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['action']) && $_GET['action'] == 'get') {
    $id = $_GET['id'];
    $query = "SELECT * FROM candidates WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $candidate = $stmt->fetch(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo json_encode($candidate);
    exit;
}

// Handle POST request for adding
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $query = "INSERT INTO candidates (election_id, candidate_number, first_name, last_name, middle_name, party_affiliation, position, campaign_slogan, biography) 
              VALUES (:election_id, :candidate_number, :first_name, :last_name, :middle_name, :party_affiliation, :position, :campaign_slogan, :biography)";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':election_id', $_POST['election_id']);
    $stmt->bindParam(':candidate_number', $_POST['candidate_number']);
    $stmt->bindParam(':first_name', $_POST['first_name']);
    $stmt->bindParam(':last_name', $_POST['last_name']);
    $stmt->bindParam(':middle_name', $_POST['middle_name']);
    $stmt->bindParam(':party_affiliation', $_POST['party_affiliation']);
    $stmt->bindParam(':position', $_POST['position']);
    $stmt->bindParam(':campaign_slogan', $_POST['campaign_slogan']);
    $stmt->bindParam(':biography', $_POST['biography']);
    
    if ($stmt->execute()) {
        header("Location: candidates.php?success=Candidate added successfully");
    } else {
        header("Location: candidates.php?error=Failed to add candidate");
    }
    exit;
}

// Handle POST request for editing
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit') {
    $query = "UPDATE candidates SET 
              election_id = :election_id,
              candidate_number = :candidate_number,
              first_name = :first_name,
              last_name = :last_name,
              middle_name = :middle_name,
              party_affiliation = :party_affiliation,
              position = :position,
              campaign_slogan = :campaign_slogan,
              status = :status,
              biography = :biography
              WHERE id = :id";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':election_id', $_POST['election_id']);
    $stmt->bindParam(':candidate_number', $_POST['candidate_number']);
    $stmt->bindParam(':first_name', $_POST['first_name']);
    $stmt->bindParam(':last_name', $_POST['last_name']);
    $stmt->bindParam(':middle_name', $_POST['middle_name']);
    $stmt->bindParam(':party_affiliation', $_POST['party_affiliation']);
    $stmt->bindParam(':position', $_POST['position']);
    $stmt->bindParam(':campaign_slogan', $_POST['campaign_slogan']);
    $stmt->bindParam(':status', $_POST['status']);
    $stmt->bindParam(':biography', $_POST['biography']);
    $stmt->bindParam(':id', $_POST['id']);
    
    if ($stmt->execute()) {
        header("Location: candidates.php?success=Candidate updated successfully");
    } else {
        header("Location: candidates.php?error=Failed to update candidate");
    }
    exit;
}

// Handle DELETE request
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['action']) && $_GET['action'] == 'delete') {
    $id = $_GET['id'];
    $query = "DELETE FROM candidates WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    
    if ($stmt->execute()) {
        header("Location: candidates.php?success=Candidate deleted successfully");
    } else {
        header("Location: candidates.php?error=Failed to delete candidate");
    }
    exit;
}
?>