<?php
session_start();
// Check if user is logged in
if (!isset($_SESSION['uid'])) {
    header("Location: index.php");
    exit();
}

// Get basic info
$uid = $_SESSION['uid'];
$search_result_html = '';

if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['keyword']) && isset($_GET['type'])) {
    $query = trim($_GET['keyword']);
    $type = $_GET['type'];

    $conn = pg_connect("host=localhost dbname=proj user=misun password=12345");

    if (!$conn) {
        $search_result_html = "<div class='text-danger text-center mt-4'>Database connection failed.</div>";
    } else {
        if ($type === 'user') {
            $result = pg_query_params($conn,
                "SELECT uid, uname FROM users WHERE uname ILIKE $1",
                array("%$query%")
            );
            $search_result_html .= "<h5 class='mt-4'>User Results:</h5>";
            while ($row = pg_fetch_assoc($result)) {
                $uname = htmlspecialchars($row['uname']);
                $uid = urlencode($row['uid']);
                $search_result_html .= "<p><a href='profile.php?profile_uid=$uid'>$uname</a></p>";
            }

        } elseif ($type === 'board') {
            $result = pg_query_params($conn,
                "SELECT bid, btitle FROM board WHERE btitle ILIKE $1",
                array("%$query%")
            );
            $search_result_html .= "<h5 class='mt-4'>Board Results:</h5>";
            while ($row = pg_fetch_assoc($result)) {
                $btitle = htmlspecialchars($row['btitle']);
                $bid = urlencode($row['bid']);
                $search_result_html .= "<p><a href='pinboard.php?bid=$bid'>$btitle</a></p>";
            }

        } elseif ($type === 'tag') {
            $result = pg_query_params($conn,
                "SELECT repin.rid as rid, picture.url as url
                 FROM tag
                 JOIN has_tag ON tag.tid = has_tag.tid
                 JOIN picture ON has_tag.pid = picture.pid
                 JOIN repin ON picture.pid = repin.pid
                 WHERE repin.is_original AND tag.content ILIKE $1",
                array("%$query%")
            );
            $search_result_html .= "<h5 class='mt-4'>Picture Results (by Tag, click to view):</h5>";
            while ($row = pg_fetch_assoc($result)) {
                $url = htmlspecialchars($row['url']);
                $rid = urlencode($row['rid']);
                $search_result_html .= "<div class='mb-3'><a href='repin.php?rid=$rid'>";
                $search_result_html .= "<img src='$url' class='img-fluid' style='max-height:200px;'><br>";
                $search_result_html .= "</a>";
                $search_result_html .= "</div>";
            }
        }
    }
}

?>


<!DOCTYPE html>
<html>
<head>
    <title>Search Page</title>
    <!-- Use https://getbootstrap.com/ -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Define widith and position of the login box below -->
    <style>
        .wide-container {
            max-width: 1000px;
            margin: 100px auto;
        }
    </style>
</head>

<!-- Home Box -->
<div class="container wide-container">
    <div class="card shadow">
        <div class="card-body">
            <!-- First line -->
            <h3 class="card-title text-center mb-4"> Search Page</h3>
            <!-- Static buttons -->
            <div class="d-flex justify-content-center gap-3 mb-4">
                <a href="home.php" class="btn btn-outline-secondary">Home</a>
                <a href="profile.php" class="btn btn-outline-primary">My Profile</a>
                <a href="create_pinboard.php" class="btn btn-outline-success">Create Pinboard</a>
                <a href="create_follow_stream.php" class="btn btn-outline-warning">Create Follow Stream</a>
                <a href="upload_image.php" class="btn btn-outline-info">Upload Image</a>
                <a href="search.php" class="btn btn-outline-dark">Search</a>
            </div>
            <form method="get" class="d-flex justify-content-center align-items-center gap-2 mt-3">
                <input type="text" name="keyword" class="form-control w-50" placeholder="Enter search keyword..." required>

                <select name="type" class="form-select w-auto" required>
                    <option value="user">Search Users by uname</option>
                    <option value="tag">Search Pictures by Tags</option>
                    <option value="board">Search Boards by Title</option>
                </select>

                <button type="submit" class="btn btn-primary">Search</button>
            </form>
            <?php if (!empty($search_result_html)): ?>
                <div class="mt-4">
                    <?php echo $search_result_html; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
