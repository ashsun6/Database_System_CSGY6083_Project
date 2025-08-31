<?php
// index.php

// Handle session (optional for redirect after login)
// session_start();


// Get the requested URI path
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$full_path = __DIR__ . $request_uri;

// If it's not the root ("/") and not an existing file, show 404
if ($request_uri !== '/' && !file_exists($full_path)) {
    http_response_code(404);
    echo "<h1>404 Not Found</h1><p>The page you requested does not exist.</p>";
    exit;
}


if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $uemail = $_POST["uemail"];
    $upassword = $_POST["upassword"];

    $conn = pg_connect("host=localhost dbname=proj user=misun password=12345");
    if (!$conn) {
        die("Connection failed");
    } else {
        // echo "Connected successfully";
    }

    // Fetch user upassword hash from the database
    $result = pg_query_params(
        $conn,
        "SELECT upassword_hash, uid FROM users WHERE uemail = $1",
        array($uemail)
    );

    if ($row = pg_fetch_assoc($result)) {
        // Check password
        $stored_hash = $row['upassword_hash'];
        if (password_verify($upassword, $stored_hash)) {
            echo "Login successful!";
            session_start();
            $_SESSION['uid'] = $row['uid'];
            $_SESSION['uemail'] = $uemail;
            // Redirect to home page
            header("Location: home.php");
            exit();
        } else {
            echo "Invalid password.";
        }
    } else {
        echo "User not found.";
    }

}

?>

<!DOCTYPE html>

<html>
<head>
    <title>Login Page</title>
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

<!-- Login Box -->
<div class="container login-container">
    <div class="card shadow">
        <div class="card-body">
            <h3 class="card-title text-center mb-4">Welcome</h3>
            <form method="post">
                    <label>Email:</label>
                    <input class="form-control" name="uemail" id="uemail" required>

                    <label>Password</label>
                    <input type="password" class="form-control" name="upassword" id="upassword" required>

                <button type="submit" class="btn btn-primary w-100">Login</button>
            </form>
            <hr> 
            <div class="text-center">
                <a href="register.php" class="btn btn-outline-secondary">Register</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>
