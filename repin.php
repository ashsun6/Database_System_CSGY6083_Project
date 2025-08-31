<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['uid'])) {
    header("Location: index.php");
    exit();
}
$uid = $_SESSION['uid'];
// Check if rip is set in the URL
if (isset($_GET['rid'])) {
    $rid = $_GET['rid'];
} else {
    header("Location: home.php");
    exit();
}

$conn = pg_connect("host=localhost dbname=proj user=misun password=12345");

// Fetch all pinboards of the user
$result = pg_query_params(
    $conn,
    "SELECT * FROM board WHERE uid = $1",
    array($uid)
);
$boards = pg_fetch_all($result);

# Fetch this repin info
// Fetch all repins on this pinboard
$result = pg_query_params(
    $conn,
    "SELECT repin.time as repin_time, 
            repin.uid as repin_uid,
            picture.url as url, 
            board.btitle as btitle,
            repin.rid as rid,
            board.bid as bid,
            U1.uname as repin_uname,
            picture.uid as original_uid,
            U2.uname as original_uname,
            U2.comment_permission as comment_permission,
            picture.pid as pid,
            repin.is_original as is_original
    FROM board
    JOIN repin on board.bid = repin.bid
    LEFT JOIN picture on repin.pid = picture.pid 
    JOIN users U1 on repin.uid = U1.uid 
    LEFT JOIN users U2 on picture.uid = U2.uid
    WHERE repin.rid = $1 ORDER BY repin.time DESC",
    array($rid)
);

$repins = pg_fetch_all($result);
if (!$repins) {
    header("Location: home.php");
    exit();
}
$repin = $repins[0];
$is_original = $repin['is_original'] === 't' ? true : false;
$is_owner = $repin['repin_uid'] === $uid ? true : false;
echo $is_owner;
echo $repin['repin_uid'];
echo $uid;
# Fetch all comments on this repin
$result = pg_query_params(
    $conn,
    "SELECT comment.time as comment_time, 
            comment.uid as comment_uid,
            comment.content as content,
            U.uname as comment_uname
    FROM comment 
    JOIN users U on comment.uid = U.uid
    WHERE comment.rid = $1 ORDER BY comment.time DESC",
    array($rid)
);
$comments = pg_fetch_all($result);

// Check if current user and repin user are the friends
$result = pg_query_params(
    $conn,
    "SELECT 1 FROM friend
     WHERE accepted = TRUE AND (
         (uid_from = $1 AND uid_to = $2) OR
         (uid_from = $2 AND uid_to = $1)
     )",
    array($uid, $repin['repin_uid'])
);
if (pg_num_rows($result) > 0 || $uid == $repin['repin_uid']) {
    // They are friends
    $is_friend = true;
} else {
    // They are not friends
    $is_friend = false;
}
$can_comment = $is_friend || $repin['comment_permission']==='t';
// Count number of like, note that likes are on the original picture
$result = pg_query_params(
    $conn,
    "SELECT COUNT(*) as like_count FROM likes WHERE pid = $1",
    array($repin['pid'])
);
$row = pg_fetch_assoc($result);
$like_count = $row['like_count'];

// Handle like
if (isset($_POST['like_picture'])) {
    //insert into likes, everyone can like, if already liked, ignore warning
    $result = @pg_query_params(
        $conn,
        "INSERT INTO likes (uid, pid) VALUES ($1, $2)",
        array($uid, $repin['pid'])
    );
    // refresh
    header("Location: repin.php?rid=$rid");
    exit();
}

// Check commenting
$nocomment_warning = "";
if (isset($_POST['comment'])) {
    if ($can_comment) {
        $comment = $_POST['comment'];
        $rid = $_POST['rid'];

        // Insert comment into the database
        $result = pg_query_params(
            $conn,
            "INSERT INTO comment (rid, uid, content) VALUES ($1, $2, $3)",
            array($rid, $uid, $comment)
        );
        // Refresh
        header("Location: repin.php?rid=$rid");
        exit();
    } else {    
        $nocomment_warning = "You need to be friend with the Repin User to comment due to their privacy setting.";
    }
}

// Handle add to pinboard
if (isset($_POST['add_to_board'])) {
    $target_bid = $_POST['target_bid'];

    // Insert into the follow_stream_pins table, suppress duplicated key error with @
    $result = @pg_query_params(
        $conn,
        "INSERT INTO repin (bid, pid, uid, is_original) VALUES ($1, $2, $3, False)",
        array($target_bid, $repin['pid'], $uid)
    );

    if ($result) {
        echo "Repin added to Pinboard successfully!";
    } else {
        echo "Error: " . pg_last_error($conn);
        echo "It's already in the selected follow stream.";
    }
}

// Handle delete repin
if (isset($_POST['delete_repin'])) {
    // Only allow delete if owner
    if ($is_owner) {
        if ($is_original) {
            // If this is the original picture, delete the picture, all repins of this picture will show a message
            $result = pg_query_params(
                $conn,
                "DELETE FROM picture WHERE pid = $1",
                array($repin['pid'])
            );
        }

        $result = pg_query_params(
            $conn,
            "DELETE FROM repin WHERE rid = $1",
            array($rid)
        );

        // After deletion redirect to home page
        header("Location: home.php");
        exit();
    }
}
?>


<!DOCTYPE html>

<html>
<head>
    <title>Repin Page</title>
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
    <h3 class="card-title text-center mb-4"> Repin Page</h3>
    <div class="card shadow">
        <div class="card-body">
            <!-- Static buttons -->
            <div class="d-flex justify-content-center gap-3 mb-4">
                <a href="home.php" class="btn btn-outline-secondary">Home</a>
                <a href="profile.php" class="btn btn-outline-primary">My Profile</a>
                <a href="create_pinboard.php" class="btn btn-outline-success">Create Pinboard</a>
                <a href="upload_image.php" class="btn btn-outline-info">Upload Image</a>
                <a href="search.php" class="btn btn-outline-dark">Search</a>
            </div>
        </div>
    </div>

    <div class="card shadow">
        <div class="card-body">

            <!-- this repin -->
             <div class="card mb-3 mx-auto" style="max-width: 400px;">
                <!-- If url is null, display  -->
                <img src="<?php echo htmlspecialchars($repin['url']); ?>" class="card-img-top" alt="Image Not Found">
                <div class="card-body">
                    <p class="card-text mb-1">
                        <!-- Display Repin and Original Upload Usernames, also link to profile page -->
                        <strong>Board:</strong>
                                    <a href="pinboard.php?bid=<?php echo urlencode($repin['bid']); ?>">
                                        <?php echo htmlspecialchars($repin['btitle']); ?>
                                    </a><br>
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
                        <?php if ($is_original): ?>
                            <div class="text-success mt-1"><em>This is the original picture upload.</em></div>
                        <?php endif; ?>
                    </p>
                    <p class="card-text">
                        <small class="text-muted"><?php echo htmlspecialchars($repin['repin_time']); ?></small>
                    </p>
                    <?php if ($is_owner): ?>
                        <form method="post" onsubmit="return confirm('Are you sure you want to delete this repin?');" class="mt-2 text-center">
                            <input type="hidden" name="delete_repin" value="1">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete Repin</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div><br>
            <!-- Add to pinboard -->
            <div>
                <form method="post" class="d-flex align-items-center justify-content-center gap-2">
                    <label for="target_bid" class="form-label mb-0">Add to my board:</label>
                    <select name="target_bid" id="target_bid" class="form-select w-auto" required>
                        <option value="" disabled selected>Select a board</option>
                        <?php foreach ($boards as $board): ?>
                            <option value="<?php echo $board['bid']; ?>">
                                <?php echo htmlspecialchars($board['btitle']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" name="add_to_board" class="btn btn-primary">Add</button>
                </form>
            </div><br>
            <!-- Likes -->
            <div class="text-center mb-3" style="max-width: 400px; margin: 0 auto;">
                <p><strong><?php echo (int)$like_count; ?> Like<?php echo $like_count == 1 ? '' : 's'; ?></strong></p>

                <form method="post">
                    <button type="submit" name="like_picture" class="btn btn-outline-danger">Like</button>
                </form>
            </div>

            <!-- Comments -->
            <?php if ($nocomment_warning): ?>
                <div class="alert alert-warning" role="alert">
                    <?php echo htmlspecialchars($nocomment_warning); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($comments)): ?>
                <div class="mt-2" style="max-width: 400px; margin: 0 auto;">
                    <h6 class="text-center mb-3">Comments</h6>
                    <?php foreach ($comments as $comment): ?>
                        <div class="card mb-2">
                            <div class="card-body p-2">
                                <p class="card-text mb-1">
                                    <strong>
                                        <a href="profile.php?profile_uid=<?php echo urlencode($comment['comment_uid']); ?>">
                                            <?php echo htmlspecialchars($comment['comment_uname']); ?>
                                        </a>
                                    </strong>: <?php echo htmlspecialchars($comment['content']); ?>
                                </p>
                                <p class="card-text mb-0">
                                    <small class="text-muted"><?php echo htmlspecialchars($comment['comment_time']); ?></small>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <br>
            <!-- Add comment -->
            <form method="post" class="mb-4">
                <div class="mb-3">
                    <label for="comment" class="form-label">Add a comment:</label>
                    <textarea name="comment" id="comment" class="form-control" rows="3" required></textarea>
                </div>
                <input type="hidden" name="rid" value="<?php echo $rid; ?>">
                <button type="submit" class="btn btn-primary">Submit</button>
            </form>


            </form>
        </div>
    </div>
</div>

</body>
</html>
