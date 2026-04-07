<?php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['action']) && $_GET['action'] == 'get') {
    $id = $_GET['id'] ?? 0;
    $query = "SELECT * FROM voters WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $voter = $stmt->fetch(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo json_encode($voter ?: []);
    exit;
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Validation function
    $errors = [];
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $date_of_birth = $_POST['date_of_birth'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $province = trim($_POST['province'] ?? '');
    $zip_code = trim($_POST['zip_code'] ?? '');
    $precinct_number = trim($_POST['precinct_number'] ?? '');
    
    if (empty($first_name) || empty($last_name)) $errors[] = 'Name required';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required';
    if (empty($date_of_birth) || strtotime($date_of_birth) === false) $errors[] = 'Valid DOB required';
    if (!in_array($gender, ['Male', 'Female', 'Other'])) $errors[] = 'Valid gender required';
    
    if (!empty($errors)) {
        header('Location: voters.php?error=' . urlencode(implode('; ', $errors)));
        exit;
    }
    
    // Generate voter_id if not provided
    $voter_id = $_POST['voter_id'] ?? 'VOT' . date('Ymd') . rand(100,999);
    
    if ($action == 'add') {
        $query = "INSERT INTO voters (voter_id, first_name, last_name, middle_name, email, phone, date_of_birth, gender, address, city, province, zip_code, precinct_number, registration_date) 
                  VALUES (:voter_id, :first_name, :last_name, :middle_name, :email, :phone, :date_of_birth, :gender, :address, :city, :province, :zip_code, :precinct_number, CURDATE())";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':voter_id', $voter_id);
        $stmt->bindParam(':first_name', $first_name);
        $stmt->bindParam(':last_name', $last_name);
        $stmt->bindParam(':middle_name', trim($_POST['middle_name'] ?? ''));
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':date_of_birth', $date_of_birth);
        $stmt->bindParam(':gender', $gender);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':city', $city);
        $stmt->bindParam(':province', $province);
        $stmt->bindParam(':zip_code', $zip_code);
        $stmt->bindParam(':precinct_number', $precinct_number);
        
        if ($stmt->execute()) {
            header("Location: voters.php?success=Voter added successfully");
        } else {
            header("Location: voters.php?error=Failed to add voter");
        }
    } elseif ($action == 'edit') {
        $id = $_POST['id'] ?? 0;
        $query = "UPDATE voters SET first_name=:first_name, last_name=:last_name, middle_name=:middle_name, email=:email, phone=:phone, date_of_birth=:date_of_birth, gender=:gender, address=:address, city=:city, province=:province, zip_code=:zip_code, precinct_number=:precinct_number WHERE id=:id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':first_name', $first_name);
        $stmt->bindParam(':last_name', $last_name);
        $stmt->bindParam(':middle_name', trim($_POST['middle_name'] ?? ''));
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':date_of_birth', $date_of_birth);
        $stmt->bindParam(':gender', $gender);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':city', $city);
        $stmt->bindParam(':province', $province);
        $stmt->bindParam(':zip_code', $zip_code);
        $stmt->bindParam(':precinct_number', $precinct_number);
        
        if ($stmt->execute()) {
            header("Location: voters.php?success=Voter updated successfully");
        } else {
            header("Location: voters.php?error=Failed to update voter");
        }
    }
    exit;
}

// Handle DELETE
if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    $id = $_GET['id'] ?? 0;
    $query = "DELETE FROM voters WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    if ($stmt->execute()) {
        header("Location: voters.php?success=Voter deleted successfully");
    } else {
        header("Location: voters.php?error=Failed to delete voter");
    }
    exit;
}
?>
