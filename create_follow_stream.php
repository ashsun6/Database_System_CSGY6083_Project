<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['uid'])) {
    header("Location: index.php");
    exit();
}
$uid = $_SESSION['uid'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $ftitle = $_POST["ftitle"];

    // Hash the password
    // https://www.php.net/manual/en/function.password-hash.php
    $hashed_password = password_hash($upassword, PASSWORD_DEFAULT);

    $conn = pg_connect("host=localhost dbname=proj user=misun password=12345");
    if (!$conn) {
        die("Connection failed");
    }

    // Insert user into the database
    $result = pg_query_params(
        $conn,
        "INSERT INTO follow_stream (ftitle, uid) VALUES ($1, $2)",
        array($ftitle, $uid)
    );

    if ($result) {
        echo "Create successful!";
        // Redirect to login page or home page
        header("Location: home.php");
        exit();
    } else {
        echo "Error: " . pg_last_error($conn);
    }
}

?>

<!DOCTYPE html>

<html>
<head>
    <title>Create Follow Stream</title>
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
            <!-- First line -->
            <h3 class="card-title text-center mb-4">Create Follow Stream</h3>


            <!-- Navigation buttons to select streams -->
            <form method="post">
                    <label>Follow Stream Title:</label>
                    <input class="form-control" name="ftitle" id="ftitle" required>
                <hr>
                <button type="submit" class="btn btn-primary w-100">Create</button>
            </form>
            <a href="home.php" class="btn btn-secondary w-100 mt-2">Back</a>
        </div>
    </div>
</div>

</body>
</html>
