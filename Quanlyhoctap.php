<?php
session_start();

// Đảm bảo người dùng đã đăng nhập
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include "Account.php";          // Chứa kết nối database ($conn)
include "Data_handler_study.php"; // Chứa các hàm saveCompletedSubject, fetchCompletedSubjects

$current_user_id = $_SESSION["user_id"];// lấy id người dùng
$current_username = $_SESSION["username"] ?? 'Khách';// lấy user name haowcj gán khách nếu không có
$display_message = '';// khởi tạo lưu thông báo hiển thị

// Lấy thông báo từ session nếu có (từ lần redirect trước)
if (isset($_SESSION['message'])) {
    $display_message = $_SESSION['message'];
    unset($_SESSION['message']); // Xóa thông báo sau khi đã hiển thị
}

// Xử lý khi form thêm môn học được gửi
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_subject'])) {
    // lấy dữu liệu từ form
    $subject_name = htmlspecialchars(trim($_POST['subject_name'] ?? ''));
    $completion_date = htmlspecialchars(trim($_POST['completion_date'] ?? ''));
    $notes = htmlspecialchars(trim($_POST['notes'] ?? ''));
// kiểm tra dữu liệu
    if (empty($subject_name)) {
        $_SESSION['message'] = "<p style='color:red; text-align:center;'>Vui lòng nhập tên môn học.</p>";
    } else {
        // gọi hàm lưu vào database
        if (saveCompletedSubject($conn, $current_user_id, $subject_name, $completion_date, $notes)) {
            $_SESSION['message'] = "<p style='color:green; text-align:center;'>Môn học '{$subject_name}' đã được thêm thành công!</p>";
        } else {
            $_SESSION['message'] = "<p style='color:red; text-align:center;'>Có lỗi xảy ra khi thêm môn học. Vui lòng thử lại.</p>";
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']); // Redirect để tránh gửi lại form
    exit();
}

// Lấy danh sách các môn học đã hoàn thành của người dùng
$completed_subjects = fetchCompletedSubjects($conn, $current_user_id);

$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Quản lý Lộ trình Chi tiết</title>
   <style>
    body{
            font-family: Arial, sans-serif;
            background-color: #e0f7e9;
            margin: 0;
            padding: 20px;
            color: #333;
    }
    @keyframes fadeIn{
        form{opacity: 0; transform: translateY(30px);}
        to{ opacity: 1; transform: translateY(0);}
    }
    .container{
        max-width: 900px;
        margin: 20px auto;
        background-color: #ffffff;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 0 20px rgba(0, 0,0, 0.1);
        animation: fadeIn 0.6s ease-in-out;
    }

    h2{
        text-align: center;
        color: #2e7d32;
        margin-bottom: 25px;
    }
    .message{
        margin-bottom: 20px;
        padding: 10px;
        border-radius: 8px;
        text-align: center;
    }
    .message p{
        margin: 0;
    }
    form{
        background-color: #f8fdf8;
        padding: 20px;
        border-radius: 10px;
        margin-bottom: 28px;
        border: 1px solid #c8e6c9;
    }
    form label{
        font-weight: bold;
            display: block;
            margin-bottom: 8px;
            color: #4CAF50;
    }
    form input[type="text"],
    form input[type="date"],
    form textarea{
        width: calc(100%-22px);
        padding: 12px;
        margin-bottom: 15px;
        border: 1px solid #a5d6a7;
        border-radius: 6px;
        font-size: 16px;
    }
    form textarea{
        resize: vertical;
        min-height: 80px;
    }
    form button{
        padding: 12px 15px;
        background-color: #4CAF50;
        color: white;;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 17px;
        transition:background-color 0.3s ease, transform 0.2s ease ;
    }
    form button:hover{
        background-color: #45a049;
        transform: translateY(-2px);
    }
    .subject-list{
        list-style: none;
        padding: 0;
    }
    .subject-item{
        background-color: #e8f5e9;
        padding: 15px 20px;
        margin-bottom: 10px;
        border-radius: 8px;
        border-left: 5px solid #66bb6a;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 2px 4px rgba(0, 0,0 ,0.5);

    }
      .subject-info strong {
            color: #2e7d32;
        }
        .subject-info p {
            margin: 5px 0 0 0;
            font-size: 0.95em;
            color: #555;
        }
        .subject-info p span {
            font-style: italic;
            color: #777;
        }
        .back-link a:hover{
            text-decoration: underline;

        }
        .subject-actions{
            /*đảm bảo nút ko bị đẩy ra ngoài */
            flex-shrink: 0;
            margin-left: 15px;/* Khoảng cách giữa thông tin và nút */
        }
        .subject-actions a{
            display: inline-block;
            white-space: nowrap;/* ngăn nút xuống dòng */
        }
        .subject-actions a:hover{
            background-color: #0056b3;
        }
   </style>
</head>
<body>
    <div class="container">
        <h2>Quản lý Lộ trình Chi tiết của <?php echo htmlspecialchars($current_username); ?></h2>

        <?php if (!empty($display_message)): ?>
            <div class="message">
                <?php echo $display_message; ?>
            </div>
        <?php endif; ?>

        <h3>Thêm môn học đã hoàn thành</h3>
        <form method="post">
            <label for="subject_name">Tên môn học:</label>
            <input type="text" name="subject_name" id="subject_name" placeholder="Ví dụ: Lập trình PHP cơ bản" required><br>

            <label for="completion_date">Ngày hoàn thành (tùy chọn):</label>
            <input type="date" name="completion_date" id="completion_date"><br>

            <label for="notes">Ghi chú (tùy chọn):</label>
            <textarea name="notes" id="notes" placeholder="Ví dụ: Học qua khóa học A trên web hoặc ở trường"></textarea><br>

            <button type="submit" name="add_subject">Thêm Môn học</button>
        </form>

        <h3>Danh sách các môn học đã hoàn thành:</h3>
        <!-- kiểm tra biến đc gán kết quả từ hàm -->
        <?php if (empty($completed_subjects)): ?>
            <p style="text-align: center; color: #777;">Chưa có môn học nào được thêm. Hãy thêm môn đầu tiên của bạn!</p>
        <?php else: ?>
            <ul class="subject-list">
                <!-- lặp phần tử trong mảng completed_subjects giá trị hiện tại là 1 mảng đại diện cho môn học sẽ đc gán vào object -->
                <?php foreach ($completed_subjects as $subject): ?>
                    <!-- vòng lặp tạo ra danh sách li -->
                    <li class="subject-item">
                        <div class="subject-info">
                            <strong><?php echo htmlspecialchars($subject['subject_name']); ?></strong>
                            <?php if (!empty($subject['completion_date'])): ?>
                                <p>Ngày hoàn thành: <span><?php echo htmlspecialchars($subject['completion_date']); ?></span></p>
                            <?php endif; ?>
                            <?php if (!empty($subject['notes'])): ?>
                                <p>Ghi chú: <span><?php echo nl2br(htmlspecialchars($subject['notes'])); ?></span></p>
                            <?php endif; ?>
                        </div>
                        <div class="subject-actions">
                            <a href="quiz_page.php?subject_id=<?php echo htmlspecialchars($subject['id']); ?>" style="padding: 8px 12px; background-color: #007bff; color: white; border-radius: 5px; text-decoration: none;">Tạo bài kiểm tra</a>
                        </div>
                        </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <div class="back-link">
        <a href="Study_navigator.php" style="font-weight: bold;">Quay lại Study Navigator AI</a>
    </div>
    </div>
</body>
</html>