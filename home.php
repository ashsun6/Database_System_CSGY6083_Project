<?php

session_start();
// Handle logout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

// Check if user is logged in
if (!isset($_SESSION['uid'])) {
    header("Location: index.php");
    exit();
}

// Get basic info
$uid = $_SESSION['uid'];

$conn = pg_connect("host=localhost dbname=proj user=misun password=12345");
$result = pg_query_params(
    $conn,
    "SELECT * FROM users WHERE uid = $1",
    array($uid)
);
$basic = pg_fetch_assoc($result);
// Get User's follow_stream
$result = pg_query_params(
    $conn,
    "SELECT * FROM follow_stream WHERE uid = $1",
    array($uid)
);

// Check if the user has a follow_stream
if ($follow_streams = pg_fetch_all($result)) {
    // User has a follow_stream
    
    // $follow_stream = $row['follow_stream'];

} else {
    // User does not have a follow_stream
    $follow_streams = null;
    echo "No follow stream found for this user.";
}


$selected_tab_idx = 0; // Default to the first tab
if (isset($_POST['selected_tab_idx'])) {
    $selected_tab_idx = intval($_POST['selected_tab_idx']);
}
$selected_fid = @$follow_streams[$selected_tab_idx]['fid'];

// Get posts in users currently selected follow_stream
$result = pg_query_params(
    $conn,
    "SELECT follow_stream.ftitle as ftitle, 
            board.bid as bid,
            board.btitle as btitle, 
            repin.time as repin_time, 
            repin.rid as rid,
            U1.uname as repin_uname, 
            repin.uid as repin_uid,
            picture.pid as pid,
            picture.url as url,
            U2.uname as original_uname,
            picture.uid as original_uid
    FROM follow_stream
    JOIN follow on follow_stream.fid = follow.fid
    JOIN board on follow.bid = board.bid
    JOIN repin on board.bid = repin.bid
    LEFT JOIN picture on repin.pid = picture.pid 
    JOIN users U1 on repin.uid = U1.uid 
    LEFT JOIN users U2 on picture.uid = U2.uid
    WHERE follow.fid=$1
    ORDER BY repin.time DESC",
    array($selected_fid)
);

$repins = pg_fetch_all($result);

# Get Tags
$result_tags = pg_query_params(
    $conn,
    "SELECT repin.rid AS rid, string_agg(tag.content, ', ') AS tags
     FROM 
     follow 
     JOIN BOARD ON follow.bid = board.bid
     JOIN repin ON board.bid = repin.bid
     JOIN picture ON repin.pid = picture.pid
     JOIN has_tag ON picture.pid = has_tag.pid
     JOIN tag ON has_tag.tid = tag.tid
     WHERE follow.fid=$1
     GROUP BY repin.rid",
     array($selected_fid)
);

$tags_by_rid = pg_fetch_all($result_tags);
// Convert each row to a map with rid as key and tags as value
$tags_map = [];
if ($tags_by_rid) {
    foreach ($tags_by_rid as $row) {
        $tags_map[(int)$row['rid']] = $row['tags'];
    }
}
?>



<!DOCTYPE html>
<html>
<head>
    <title>Home Page</title>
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
            <h3 class="card-title text-center mb-4"> <?php echo htmlspecialchars($basic['uname']); ?> Home Page</h3>
            <!-- Static buttons -->
            <div class="d-flex justify-content-center gap-3 mb-4">
                <a href="home.php" class="btn btn-outline-secondary">Home</a>
                <a href="profile.php" class="btn btn-outline-primary">My Profile</a>
                <a href="create_pinboard.php" class="btn btn-outline-success">Create Pinboard</a>
                <a href="create_follow_stream.php" class="btn btn-outline-warning">Create Follow Stream</a>
                <a href="upload_image.php" class="btn btn-outline-info">Upload Image</a>
                <a href="search.php" class="btn btn-outline-dark">Search</a>
            </div>
            <!-- Horizontal Nav Tabs -->
            <ul class="nav nav-tabs mb-3" id="follow_stream_tabs" role="tablist">
            <?php if (!empty($follow_streams)): ?>
                <?php foreach ($follow_streams as $index => $stream): ?>
                    <li class="nav-item" role="presentation">
                        <form method="post" style="display: inline;">
                            <input type="hidden" name="selected_tab_idx" value="<?php echo $index; ?>">
                            <button class="nav-link <?php echo $index === $selected_tab_idx ? 'active' : ''; ?>"
                                    id="tab-<?php echo $stream['fid']; ?>-tab"
                                    type="submit"
                                    role="tab">
                                <?php echo htmlspecialchars($stream['ftitle']); ?>
                            </button>
                        </form>
                    </li>
                <?php endforeach; ?>
            <?php endif; ?>
            </ul>

            <?php if (!empty($repins)): ?>
                <div class="mt-4">
                    <?php foreach ($repins as $repin): ?>
                        <div class="card mb-3 mx-auto" style="max-width: 400px;">
                            <a href="repin.php?rid=<?php echo urlencode($repin['rid']); ?>">
                                <img src="<?php echo htmlspecialchars($repin['url']); ?>" class="card-img-top" alt="Image Not Found">
                            </a>
                            <div class="card-body">
                                <p class="card-text mb-1">
                                    <!-- Display Board name and make it a link to the board page -->
                                    <strong>Board:</strong>
                                    <a href="pinboard.php?bid=<?php echo urlencode($repin['bid']); ?>">
                                        <?php echo htmlspecialchars($repin['btitle']); ?>
                                    </a><br>
                                    <!-- Display Repin and Original Upload Usernames, also link to profile page -->
                                    <strong>Repinned By:</strong>
                                    <a href="profile.php?profile_uid=<?php echo urlencode($repin['repin_uid']); ?>">
                                        <?php echo htmlspecialchars($repin['repin_uname']); ?>
                                    </a><br>
                                    <strong>Original Upload By:</strong>
                                    <?php if (!empty($repin['original_uname'])): ?>
                                        <a href="profile.php?profile_uid=<?php echo urlencode($repin['original_uid']); ?>">
                                            <?php echo htmlspecialchars($repin['original_uname']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">Original Post Deleted</span>
                                    <?php endif; ?>

                                    <!-- Tags -->
                                    <?php if (!empty($tags_map[(int)$repin['rid']])): ?>
                                        <p class="card-text"><strong>Tags:</strong> <?php echo htmlspecialchars($tags_map[(int)$repin['rid']]); ?></p>
                                    <?php endif; ?>
                                </p>
                                <p class="card-text">
                                    <small class="text-muted"><?php echo htmlspecialchars($repin['repin_time']); ?></small>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>

                </div>
            <?php else: ?>
                <p class="text-center mt-4">No repins found for this stream.</p>
            <?php endif; ?>

            <!-- logout button -->
            <form method="post" class="text-center">
                <button type="submit" name="logout" class="btn btn-danger">Logout</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>
