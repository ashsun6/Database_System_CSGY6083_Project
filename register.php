<?php

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $uname = $_POST["uname"];
    $uemail = $_POST["uemail"];
    $upassword = $_POST["password"];
    $comment_permission = isset($_POST["comment_permission"]) ? 1 : 0;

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
        "INSERT INTO users (uname, uemail, upassword_hash, comment_permission) VALUES ($1, $2, $3, $4)",
        array($uname, $uemail, $hashed_password, $comment_permission)
    );

    if ($result) {
        echo "Registration successful!";
        // Redirect to login page or home page
        header("Location: index.php");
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
            <h3 class="card-title text-center mb-4">New User Registration</h3>
            <form method="post">
                    <label>Name:</label>
                    <input class="form-control" name="uname" id="uname" required>

                    <label>Email:</label>
                    <input type="email" class="form-control" name="uemail" id="uemail" required>

                    <label>Password</label>
                    <input type="password" class="form-control" name="password" id="password" required>

                    <label class="form-check-label" for="comment_permission">Allow Non-friend to comment on your posts?</label>
                    <input class="form-check-input" type="checkbox" id="comment_permission" name="comment_permission" value="1">
                <hr>
                <button type="submit" class="btn btn-primary w-100">Register</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>
