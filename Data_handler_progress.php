<?php
// File: Data_handler_progress.php

/**
 * Thêm một mục tiến độ học tập mới vào cơ sở dữ liệu.
 * @param mysqli $conn Kết nối cơ sở dữ liệu.
 * @param int $user_id ID của người dùng.
 * @param string $description Mô tả mục tiến độ (ví dụ: "Học Python cơ bản").
 * @return bool True nếu thêm thành công, false nếu ngược lại.
 */
function addProgressItem($conn, $user_id, $description) {
    $stmt = $conn->prepare("INSERT INTO progress_data (user_id, roadmap_item_description, status, start_date) VALUES (?, ?, ?, CURDATE())");
    $status = 'not_started'; // Mặc định khi thêm mới
    $stmt->bind_param("iss", $user_id, $description, $status);
    $success = $stmt->execute();
    $stmt->close();
    return $success;
}

/**
 * Lấy tất cả các mục tiến độ học tập của một người dùng.
 * @param mysqli $conn Kết nối cơ sở dữ liệu.
 * @param int $user_id ID của người dùng.
 * @return array Mảng chứa các mục tiến độ.
 */
function fetchProgressItems($conn, $user_id) {
    $items = [];
    $stmt = $conn->prepare("SELECT id, roadmap_item_description, status, start_date, completion_date, notes FROM progress_data WHERE user_id = ? ORDER BY id DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    $stmt->close();
    return $items;
}

/**
 * Cập nhật trạng thái, ghi chú và ngày hoàn thành của một mục tiến độ.
 * @param mysqli $conn Kết nối cơ sở dữ liệu.
 * @param int $id ID của mục tiến độ cần cập nhật.
 * @param string $status Trạng thái mới ('not_started', 'in_progress', 'completed').
 * @param string $notes Ghi chú mới.
 * @return bool True nếu cập nhật thành công, false nếu ngược lại.
 */
function updateProgressItem($conn, $id, $status, $notes) {
    // Xác định ngày hoàn thành chỉ khi trạng thái được đặt là 'completed'
    // Đảm bảo completion_date được đặt là NULL nếu trạng thái không phải là 'completed'
    if ($status === 'completed') {
        $stmt = $conn->prepare("UPDATE progress_data SET status = ?, notes = ?, completion_date = CURDATE() WHERE id = ?");
        $stmt->bind_param("ssi", $status, $notes, $id);
    } else {
        $stmt = $conn->prepare("UPDATE progress_data SET status = ?, notes = ?, completion_date = NULL WHERE id = ?");
        $stmt->bind_param("ssi", $status, $notes, $id);
    }
    $success = $stmt->execute();
    $stmt->close();
    return $success;
}

/**
 * Xóa một mục tiến độ học tập.
 * @param mysqli $conn Kết nối cơ sở dữ liệu.
 * @param int $id ID của mục tiến độ cần xóa.
 * @return bool True nếu xóa thành công, false nếu ngược lại.
 */
function deleteProgressItem($conn, $id) {
    $stmt = $conn->prepare("DELETE FROM progress_data WHERE id = ?");
    $stmt->bind_param("i", $id);
    $success = $stmt->execute();
    $stmt->close();
    return $success;
}
?>