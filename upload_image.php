<?php
session_start();
if (!isset($_SESSION['uid'])) {
    header("Location: index.php");
    exit();
}
$uid = $_SESSION['uid'];

$upload_dir = __DIR__ . '/image/';
$base_url = 'image/'; 

// Store the uploaded image in the database
$conn = pg_connect("host=localhost dbname=proj user=misun password=12345");
if (!$conn) {
    die("Connection failed");
}

# Fetch user's pinboards
$result = pg_query_params(
    $conn,
    "SELECT * FROM board WHERE uid = $1",
    array($uid)
);
$pinboards = pg_fetch_all($result);
# If no pinboards, redirect to create_pinboard.php
if (!$pinboards) {
    echo "You have no pinboards. Please create one.";
    header("Location: create_pinboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $generated_url = '';
    // Upload via URL
    if (!empty($_POST['url'])) {
        $url = $_POST['url'];
        $image_data = @file_get_contents($url);
        if ($image_data === false) {
            echo "Failed to download image from URL.";
        } else {
            $ext = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION);
            if (!$ext) $ext = 'jpg'; // default extension
            // https://stackoverflow.com/questions/1846202/how-to-generate-a-random-unique-alphanumeric-string
            $filename = bin2hex(random_bytes(20)) . '.' . $ext;
            file_put_contents($upload_dir . $filename, $image_data);
            $generated_url = $base_url . $filename;
        }
    }
    // Upload via file input
    elseif (!empty($_FILES['file']['name'])) {
        $tmp = $_FILES['file']['tmp_name'];
        $ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
        $filename = bin2hex(random_bytes(20)) . '.' . $ext;
        move_uploaded_file($tmp, $upload_dir . $filename);
        $generated_url = $base_url . $filename;
    }
    // echo "<img src='$generated_url' class='img-fluid' alt='Uploaded Image'>";
    // Insert image URL into the database
    $result = pg_query_params(
        $conn,
        "INSERT INTO picture (url, uid, image_blob) VALUES ($1, $2, $3) RETURNING pid",
        // https://www.php.net/manual/en/function.pg-escape-bytea.php
        array($generated_url, $uid, pg_escape_bytea(file_get_contents($generated_url)))
    ); // Store the file in both image directory and database but we never use the database
    // Check if the query succeeded
    if (!$result) {
        echo "Error: " . pg_last_error($conn);
        exit();
    }
    // Get generated pid
    $row = pg_fetch_assoc($result);
    $pid = $row['pid']; 

    echo "<img src='$generated_url' class='img-fluid' alt='Uploaded Image'>";
   
    # Process tags, insert into tag table
    $tags_raw = $_POST['tags'] ?? '';
    $tags_array = array_map('trim', explode(',', $tags_raw));  // ["nature", "sunset", "beach"]

    # For each tag check if it exists in the tag(tid,content) table, if not insert it. Get tid
    foreach ($tags_array as $tag) {
        $result = pg_query_params(
            $conn,
            "SELECT tid FROM tag WHERE content = $1",
            array($tag)
        );
        if ($row = pg_fetch_assoc($result)) {
            $tid = $row['tid'];
        } else {
            // Insert new tag
            $result = pg_query_params(
                $conn,
                "INSERT INTO tag (content) VALUES ($1) RETURNING tid",
                array($tag)
            );
            if ($result) {
                $row = pg_fetch_assoc($result);
                $tid = $row['tid'];
            } else {
                echo "Error: " . pg_last_error($conn);
            }
        }
        # Insert into has_tag(pid, tid)
        $result = pg_query_params(
            $conn,
            "INSERT INTO has_tag (pid, tid) VALUES ($1, $2)",
            array($pid, $tid)
        );
    }

    # Create original repin and add to target_bid
    $target_bid = $_POST['target_bid'];
    $result = pg_query_params(
        $conn,
        "INSERT INTO repin (pid, bid, uid, is_original) VALUES ($1, $2, $3, true)",
        array($pid, $target_bid, $uid)
    );

    # Go to the pinboard page that the user just added to
    if ($result) {
        header("Location: pinboard.php?bid=$target_bid");
        exit();
    } else {
        echo "Error: " . pg_last_error($conn);
    }
}
?>

<!DOCTYPE html>

<html>
<head>
    <title>Upload Image</title>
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
            <h3 class="card-title text-center mb-4">Upload Image</h3>


            <!-- Upload file or through URL -->
            <form method="post" enctype="multipart/form-data">
                <label>Upload via URL:</label>
                <input class="form-control mb-3" type="url" name="url" id="url">

                <label>Or upload a file:</label>
                <input class="form-control mb-3" type="file" name="file" accept="image/*">
                
                <label>Tags (comma-separated):</label>
                <input class="form-control mb-3" type="text" name="tags" placeholder="e.g. dog, cat, bird">

                <label>Select Pinboard:</label>
                <select name="target_bid" class="form-select mb-3" required>
                    <option value="" disabled selected>Select a pinboard</option>
                    <?php foreach ($pinboards as $board): ?>
                        <option value="<?php echo $board['bid']; ?>">
                            <?php echo htmlspecialchars($board['btitle']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn btn-primary w-100">Upload</button>
                <a href="home.php" class="btn btn-secondary w-100 mt-2">Back</a>
            </form>
            
        </div>
    </div>
</div>

</body>
</html>
