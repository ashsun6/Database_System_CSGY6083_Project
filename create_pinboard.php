<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['uid'])) {
    header("Location: index.php");
    exit();
}

// Get basic info
$uid = $_SESSION['uid'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $btitle = $_POST["btitle"];


    $conn = pg_connect("host=localhost dbname=proj user=misun password=12345");
    if (!$conn) {
        die("Connection failed");
    }

    // Insert user into the database, get the generated bid
    $result = pg_query_params(
        $conn,
        "INSERT INTO board (btitle, uid) VALUES ($1, $2) RETURNING bid",
        array($btitle, $uid)
    );
    
    // go to pinboard.php with the generated bid
    if ($result) {
        $row = pg_fetch_assoc($result);
        $bid = $row['bid'];
        header("Location: pinboard.php?bid=$bid");
        exit();
    } else {
        echo "Error: " . pg_last_error($conn);
    }
}

?>

<!DOCTYPE html>

<html>
<head>
    <title>Register Page</title>
    <!-- Use https://getbootstrap.com/ -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Define widith and position of the login box below -->
    <style>
        .login-container {
            max-width: 400px;
            margin: 100px auto;
        }
    </style>
</head>

<div class="container login-container">
    <div class="card shadow">
        <div class="card-body">
            <h3 class="card-title text-center mb-4">Create a new Pinboard</h3>
            <form method="post">
                    <label>Board Title:</label>
                    <input class="form-control" name="btitle" id="btitle" required>
                <hr>
                <button type="submit" class="btn btn-primary w-100">Create</button>
            </form>
            <a href="home.php" class="btn btn-secondary w-100 mt-2">Back</a>
        </div>
    </div>
</div>

</body>
</html>
