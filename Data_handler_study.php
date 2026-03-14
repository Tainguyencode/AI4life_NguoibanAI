<?php
include "Account.php";

function saveStudyData(mysqli $conn, int $user_id, string $subject, string $projects, string $skills, string $experience = "", string $position = "", string $goal = ""): bool
{
    $sql = "INSERT INTO sndata (user_id, subject, projects, skills, experience, position, goal) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("Prepare failed (saveStudyData): " . $conn->error);
        return false;
    }
    $stmt->bind_param("issssss", $user_id, $subject, $projects, $skills, $experience, $position, $goal);
    if ($stmt->execute()) {
        $stmt->close();
        return true;
    } else {
        error_log("Execute failed (saveStudyData): " . $stmt->error);
        $stmt->close();
        return false;
    }
}

function updateStudyData(mysqli $conn, int $id, int $user_id, string $subject, string $projects, string $skills, string $experience = "", string $position = "", string $goal = ""): bool
{
    $sql = "UPDATE sndata SET subject = ?, projects = ?, skills = ?, experience = ?, position = ?, goal = ? WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("Prepare failed (updateStudyData): " . $conn->error);
        return false;
    }
    $stmt->bind_param("ssssssii", $subject, $projects, $skills, $experience, $position, $goal, $id, $user_id);
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $stmt->close();
            return true;
        } else {
            error_log("No rows updated for sndata ID: $id, User ID: $user_id (updateStudyData)");
            $stmt->close();
            return false;
        }
    } else {
        error_log("Execute failed (updateStudyData): " . $stmt->error);
        $stmt->close();
        return false;
    }
}

function fetchStudyData(mysqli $conn, int $user_id): ?array
{
    $sql = "SELECT id, subject, projects, skills, experience, position, goal FROM sndata WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("Prepare failed (fetchStudyData): " . $conn->error);
        return null;
    }
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $data = $result->fetch_assoc();
            $stmt->close();
            return $data;
        } else {
            $stmt->close();
            return null;
        }
    } else {
        error_log("Execute failed (fetchStudyData): " . $stmt->error);
        $stmt->close();
        return null;
    }
}
// lưu các môn đã hoàn thành vào database
     /**
      * Summary of saveCompletedSubject
      * @param mixed $conn
      * @param mixed $user_id
      * @param mixed $subject_name
      * @param mixed $completion_date
      * @param mixed $notes
      * @return bool
      */
     function saveCompletedSubject($conn, $user_id, $subject_name, $completion_date = null, $notes = null) {
    $stmt = $conn->prepare("INSERT INTO completed_subjects (user_id, subject_name, completion_date, notes) VALUES (?, ?, ?, ?)");
    if ($stmt === false) {
        error_log("Prepare failed: " . $conn->error);
        return false;
    }

    // Bind parameters
    // "s" for string, "i" for integer, "d" for double, "b" for blob
    $stmt->bind_param("isss", $user_id, $subject_name, $completion_date, $notes);

    if ($stmt->execute()) {
        $stmt->close();
        return true;
    } else {
        error_log("Execute failed: " . $stmt->error);
        $stmt->close();
        return false;
    }
}
/**
 * Summary of fetchCompletedSubjects
 * @param mixed $conn
 * @param mixed $user_id
 * @return array
 */
function fetchCompletedSubjects($conn, $user_id) {
    $subjects = [];
    $stmt = $conn->prepare("SELECT id, subject_name, completion_date, notes FROM completed_subjects WHERE user_id = ? ORDER BY completion_date DESC, created_at DESC");
    if ($stmt === false) {
        error_log("Prepare failed: " . $conn->error);
        return [];
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
    
    $stmt->close();
    return $subjects;
}
?>