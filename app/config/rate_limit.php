<?php
function is_rate_limited($conn, $action, $max, $windowSeconds) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $conn->prepare(
        "SELECT COUNT(*) FROM rate_limits
         WHERE ip = ? AND action = ?
         AND attempted_at > (NOW() - INTERVAL ? SECOND)"
    );
    $stmt->bind_param("ssi", $ip, $action, $windowSeconds);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();
    return $count >= $max;
}

function record_attempt($conn, $action) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $conn->prepare("INSERT INTO rate_limits (ip, action) VALUES (?, ?)");
    $stmt->bind_param("ss", $ip, $action);
    $stmt->execute();
    $stmt->close();

    // පරණ records ඉවත් කිරීම (කලාතුරකින්)
    if (random_int(1, 50) === 1) {
        $conn->query("DELETE FROM rate_limits WHERE attempted_at < (NOW() - INTERVAL 1 DAY)");
    }
}

function clear_attempts($conn, $action) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $conn->prepare("DELETE FROM rate_limits WHERE ip = ? AND action = ?");
    $stmt->bind_param("ss", $ip, $action);
    $stmt->execute();
    $stmt->close();
}