<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['uid'])) {
    header("Location: index.php");
    exit();
}
$uid = $_SESSION['uid'];
// Check if bid is set in the URL
if (isset($_GET['bid'])) {
    $bid = $_GET['bid'];
} else {
    header("Location: home.php");
    exit();
}



$conn = pg_connect("host=localhost dbname=proj user=misun password=12345");

# Fetch all repins on this pinboard
$result = pg_query_params(
    $conn,
    "SELECT * FROM board WHERE bid = $1",
    array($bid)
);
$greet = "";
if ($basic = pg_fetch_assoc($result)) {

} else {
    echo "Something is wrong";
    header("Location: home.php");
    exit();
}
$is_own = ($basic['uid'] == $uid);

# Fetch current user's follow stream in case user want to add this pinboard to their follow stream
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

if (isset($_POST['add_to_stream'])) {
    $selected_fid = $_POST['selected_fid'];

    // Insert into the follow_stream_pins table, suppress duplicated key error with @
    $result = @pg_query_params(
        $conn,
        "INSERT INTO follow (fid, bid) VALUES ($1, $2)",
        array($selected_fid, $bid)
    );

    if ($result) {
        echo "Pinboard added to follow stream successfully!";
    } else {
        echo "It's already in the selected follow stream.";
    }
}

// Fetch all repins on this pinboard
$result = pg_query_params(
    $conn,
    "SELECT repin.time as repin_time, 
            repin.uid as repin_uid,
            repin.rid as rid,
            picture.url as url, 
            board.btitle as btitle,
            U1.uname as repin_uname,
            picture.uid as original_uid,
            U2.uname as original_uname,
            picture.pid as pid
    FROM board
    JOIN repin on board.bid = repin.bid
    LEFT JOIN picture on repin.pid = picture.pid 
    JOIN users U1 on repin.uid = U1.uid 
    LEFT JOIN users U2 on picture.uid = U2.uid
    WHERE board.bid = $1 ORDER BY repin.time DESC",
    array($bid)
);
$repins = pg_fetch_all($result);
# Get Tags
$result_tags = pg_query_params(
    $conn,
    "SELECT repin.rid AS rid, string_agg(tag.content, ', ') AS tags
     FROM  BOARD
     JOIN repin ON board.bid = repin.bid
     JOIN picture ON repin.pid = picture.pid
     JOIN has_tag ON picture.pid = has_tag.pid
     JOIN tag ON has_tag.tid = tag.tid
     WHERE BOARD.bid=$1
     GROUP BY repin.rid",
     array($bid)
);

$tags_by_rid = pg_fetch_all($result_tags);
// Convert each row to a map with rid as key and tags as value
$tags_map = [];
if ($tags_by_rid) {
    foreach ($tags_by_rid as $row) {
        $tags_map[(int)$row['rid']] = $row['tags'];
    }
}

if (isset($_POST['delete_board']) && $is_own) {
    // For any original repin, we need to explicitly delete the picture
    $result = pg_query_params(
        $conn,
        "DELETE FROM picture WHERE pid IN (SELECT pid FROM repin WHERE bid = $1 AND is_original)",
        array($bid)
    );

    // Then delete the repins
    $result = pg_query_params(
        $conn,
        "DELETE FROM board WHERE bid = $1",
        array($bid)
    ); // This will cascade delete all repins

    header("Location: profile.php");
    exit();
}

?>



<!DOCTYPE html>

<html>
<head>
    <title>Pinboard Page</title>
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
            <h3 class="card-title text-center mb-4">Pinboard Page for <?php echo htmlspecialchars($basic['btitle']); ?></h3>
            <!-- Static buttons -->
            <div class="d-flex justify-content-center gap-3 mb-4">
                <a href="home.php" class="btn btn-outline-secondary">Home</a>
                <a href="profile.php" class="btn btn-outline-primary">My Profile</a>
                <a href="create_pinboard.php" class="btn btn-outline-success">Create Pinboard</a>
                <a href="create_follow_stream.php" class="btn btn-outline-warning">Create Follow Stream</a>
                <a href="upload_image.php" class="btn btn-outline-info">Upload Image</a>
                <a href="search.php" class="btn btn-outline-dark">Search</a>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="card shadow">
        <div class="card-body">
            <?php if ($is_own): ?>
                <form method="post" class="text-center mb-3" onsubmit="return confirm('Are you sure you want to delete this board?');">
                    <input type="hidden" name="delete_board" value="1">
                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete Pinboard</button>
                </form>
            <?php endif; ?>

            <!-- follow_streams -->
             <form method="post" class="d-flex align-items-center justify-content-center gap-2">
                <label for="selected_fid" class="form-label mb-0">Add to Follow Stream:</label>

                <select name="selected_fid" id="selected_fid" class="form-select w-auto" required>
                    <option value="" disabled selected>Select a stream</option>
                    <?php foreach ($follow_streams as $stream): ?>
                        <option value="<?php echo $stream['fid']; ?>">
                            <?php echo htmlspecialchars($stream['ftitle']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <input type="hidden" name="bid" value="<?php echo $bid; ?>">
                <button type="submit" name="add_to_stream" class="btn btn-primary">Add</button>
            </form>
            <?php if (!empty($repins)): ?>
            <div class="mt-4">
                <?php foreach ($repins as $repin): ?>
                    <div class="card mb-3 mx-auto" style="max-width: 400px;">
                        <a href="repin.php?rid=<?php echo urlencode($repin['rid']); ?>">
                            <img src="<?php echo htmlspecialchars($repin['url']); ?>" class="card-img-top" alt="Image Not Found">
                        </a>
                        <div class="card-body">
                            <p class="card-text mb-1">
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
            <?php endif; ?>

        </div>
    </div>
</div>

</body>
</html>
