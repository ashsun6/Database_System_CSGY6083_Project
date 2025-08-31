<?php
session_start();
if (!isset($_SESSION['uid'])) {
    header("Location: index.php");
    exit();
}
$uid = $_SESSION['uid'];


// Check if we're loading user's own profile or someone else's
if (isset($_GET['profile_uid'])) {
    $profile_uid = $_GET['profile_uid'];      
} else {
     # By default, load user's own profile
    $profile_uid = $_SESSION['uid'];
}

$is_own_profile = $uid === $profile_uid;


$conn = pg_connect("host=localhost dbname=proj user=misun password=12345");
$result = pg_query_params(
    $conn,
    "SELECT * FROM users WHERE uid = $1",
    array($profile_uid)
);
$greet = "";
if ($row = pg_fetch_assoc($result)) {
    // Check password
    if ($is_own_profile) {
        $greet =  "My Profile";
    } else {
        $greet =  "Welcome to " . htmlspecialchars($row['uname']) . "'s Profile";
    }
} else {
   // not found, go home
   header("Location: home.php");
}

// Fetch all pinboards of the user
$result = pg_query_params(
    $conn,
    "SELECT * FROM board WHERE uid = $1",
    array($profile_uid)
);
$boards = pg_fetch_all($result);

$selected_tab_idx = 0; // Default to the first tab
if (isset($_POST['selected_tab_idx'])) {
    $selected_tab_idx = intval($_POST['selected_tab_idx']);
}

$selected_bid = @$boards[$selected_tab_idx]['bid'];

// Fetch all repins of selected pinboard
$result = pg_query_params(
    $conn,
    "SELECT repin.time as repin_time, 
            repin.uid as repin_uid,
            repin.rid as rid,
            picture.url as url, 
            board.btitle as btitle,
            board.bid as bid,
            U1.uname as repin_uname,
            picture.uid as original_uid,
            U2.uname as original_uname,
            picture.pid as pid
    FROM board 
    JOIN repin ON board.bid = repin.bid
    LEFT JOIN picture ON repin.pid = picture.pid
    JOIN users U1 ON repin.uid = U1.uid
    LEFT JOIN users U2 ON picture.uid = U2.uid
    WHERE board.bid = $1 ORDER BY repin.time DESC",
    array($selected_bid)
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
     array($selected_bid)
);

$tags_by_rid = pg_fetch_all($result_tags);
// Convert each row to a map with rid as key and tags as value
$tags_map = [];
if ($tags_by_rid) {
    foreach ($tags_by_rid as $row) {
        $tags_map[(int)$row['rid']] = $row['tags'];
    }
}

if ($is_own_profile) {
    // Fetch all the friends
    $result = pg_query_params(
        $conn,
        "SELECT u.uid, u.uname
        FROM friend f
        JOIN users u ON (
            (f.uid_from = $1 AND u.uid = f.uid_to) OR
            (f.uid_to = $1 AND u.uid = f.uid_from)
        )
        WHERE f.accepted = TRUE;",
        array($uid)
    );
    $accepted_friends = pg_fetch_all($result);

    $result = pg_query_params(
        $conn,
        "SELECT u.uid, u.uname
        FROM friend f
        JOIN users u ON (
            (f.uid_to = $1 AND u.uid = f.uid_from)
        )
        WHERE f.accepted = False;",
        array($uid)
    );
    $pending_friends = pg_fetch_all($result);
}

// Handle friend requests accept/reject/delete
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Accept friend
    if (isset($_POST['accept_uid'])) {
        $from_uid = intval($_POST['accept_uid']);
        pg_query_params(
            $conn,
            "UPDATE friend SET accepted = TRUE, time_accept = CURRENT_TIMESTAMP
             WHERE uid_from = $1 AND uid_to = $2",
            array($from_uid, $uid)
        );
        header("Location: profile.php?profile_uid=$profile_uid");
        exit();
    }

    // Delete pending request
    if (isset($_POST['reject_uid'])) {
        $from_uid = intval($_POST['reject_uid']);
        pg_query_params(
            $conn,
            "DELETE FROM friend WHERE uid_from = $1 AND uid_to = $2",
            array($from_uid, $uid)
        );
        header("Location: profile.php?profile_uid=$profile_uid");
        exit();
    }

    // Delete accepted friend (bidirectional)
    if (isset($_POST['delete_friend_uid'])) {
        $friend_uid = intval($_POST['delete_friend_uid']);
        pg_query_params(
            $conn,
            "DELETE FROM friend 
             WHERE (uid_from = $1 AND uid_to = $2) OR (uid_from = $2 AND uid_to = $1)",
            array($uid, $friend_uid)
        );
        header("Location: profile.php?profile_uid=$profile_uid");
        exit();
    }
    // Send friend request
    if (isset($_POST['send_request_uid'])) {
        $to_uid = intval($_POST['send_request_uid']);
        pg_query_params(
            $conn,
            "INSERT INTO friend (uid_from, uid_to, accepted) VALUES ($1, $2, FALSE)",
            array($uid, $to_uid)
        );
        // Refresh
        header("Location: profile.php?profile_uid=$profile_uid");
        exit();
    }
}

?>

<!DOCTYPE html>

<html>
<head>
    <title>Profile Page</title>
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

<div class="container wide-container">
    <div class="card shadow">
        <div class="card-body">
            <h3 class="card-title text-center mb-4"> <?php echo $greet; ?> </h3>
            <!-- Static buttons -->
            <div class="d-flex justify-content-center gap-3 mb-4">
                <a href="home.php" class="btn btn-outline-secondary">Home</a>
                <a href="profile.php" class="btn btn-outline-primary">My Profile</a>
                <a href="create_pinboard.php" class="btn btn-outline-success">Create Pinboard</a>
                <a href="create_follow_stream.php" class="btn btn-outline-warning">Create Follow Stream</a>
                <a href="upload_image.php" class="btn btn-outline-info">Upload Image</a>
                <a href="search.php" class="btn btn-outline-dark">Search</a>
            </div>
            <!-- Handle Friends function -->
            <?php if ($is_own_profile): ?>
                <div class="container mt-4">
                    <div class="row">
                        <!-- Accepted Friends -->
                        <div class="col-md-6">
                            <h5 class="mb-3">Friends</h5>
                            <?php if (!empty($accepted_friends)): ?>
                                <ul class="list-group">
                                    <?php foreach ($accepted_friends as $friend): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <a href="profile.php?profile_uid=<?php echo $friend['uid']; ?>">
                                                <?php echo htmlspecialchars($friend['uname']); ?>
                                            </a>
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="delete_friend_uid" value="<?php echo $friend['uid']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="text-muted">No friends yet.</p>
                            <?php endif; ?>
                        </div>

                        <!-- Pending Requests -->
                        <div class="col-md-6">
                            <h5 class="mb-3">Pending Friend Requests</h5>
                            <?php if (!empty($pending_friends)): ?>
                                <ul class="list-group">
                                    <?php foreach ($pending_friends as $friend): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <a href="profile.php?profile_uid=<?php echo $friend['uid']; ?>">
                                                <?php echo htmlspecialchars($friend['uname']); ?>
                                            </a>
                                            <div class="btn-group" role="group">
                                                <form method="post" style="display:inline;">
                                                    <input type="hidden" name="accept_uid" value="<?php echo $friend['uid']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-success">Accept</button>
                                                </form>
                                                <form method="post" style="display:inline;">
                                                    <input type="hidden" name="reject_uid" value="<?php echo $friend['uid']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                </form>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="text-muted">No pending requests.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                    <!-- Send friend request -->
                    <div class="text-center mt-4">
                        <form method="post">
                            <input type="hidden" name="send_request_uid" value="<?php echo $profile_uid; ?>">
                            <button type="submit" class="btn btn-primary">Send Friend Request</button>
                        </form>
                    </div>
                <?php endif; ?>

            <!-- Horizontal Nav Tabs -->
            <ul class="nav nav-tabs mb-3" id="follow_stream_tabs" role="tablist">
                <!-- A static button as first element of my tabs to create new follow stream -->
                <!-- Copied from home page but this is boards instead of stream -->
            
                <?php foreach ($boards as $index => $stream): ?>
                    <li class="nav-item" role="presentation">
                        <form method="post" style="display: inline;">
                            <input type="hidden" name="selected_tab_idx" value="<?php echo $index; ?>">
                            <button class="nav-link <?php echo $index === $selected_tab_idx ? 'active' : ''; ?>"
                                    id="tab-<?php echo $stream['bid']; ?>-tab"
                                    type="submit"
                                    role="tab">
                                <?php echo htmlspecialchars($stream['btitle']); ?>
                            </button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>

            <!-- Repins of the selected pinboard -->
            <?php if (!empty($repins)): ?>
                <div class="mt-4">
                    <?php foreach ($repins as $repin): ?>
                        <div class="card mb-3 mx-auto" style="max-width: 400px;">
                            <a href="repin.php?rid=<?php echo urlencode($repin['rid']); ?>">
                                <img src="<?php echo htmlspecialchars($repin['url']); ?>" class="card-img-top" alt="Image Not Found">
                            </a>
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
                <p class="text-center mt-4">No repins found for this board.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
