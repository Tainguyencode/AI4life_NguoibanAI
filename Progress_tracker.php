<?php
session_start();
        // Đảm bảo người dùng đã đăng nhập và có user_id trong session
    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php"); // Chuyển hướng về trang đăng nhập nếu chưa đăng nhập
        exit();
    }

    include "Account.php";
    include "Data_handler_progress.php";

    $display_message='';// hiển thị thông báo
    $current_user_id=$_SESSION["user_id"];
    // Lấy thông báo từ session nếu có (từ lần redirect trước)
if (isset($_SESSION['message'])) {
    $display_message = $_SESSION['message'];
    unset($_SESSION['message']); // Xóa thông báo sau khi đã hiển thị
}

// --- Xử lý yêu cầu POST ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Xử lý thêm mục tiến độ mới
    if (isset($_POST['add_item'])) {
        $description = htmlspecialchars(trim($_POST['new_item_description'] ?? ''));
        if (!empty($description)) {
            if (addProgressItem($conn, $current_user_id, $description)) {
                $_SESSION['message'] = "<p style='color:green; text-align:center;'>Đã thêm mục tiến độ mới thành công!</p>";
            } else {
                $_SESSION['message'] = "<p style='color:red; text-align:center;'>Có lỗi khi thêm mục tiến độ. Vui lòng thử lại.</p>";
            }
        } else {
            $_SESSION['message'] = "<p style='color:orange; text-align:center;'>Vui lòng nhập mô tả cho mục tiến độ.</p>";
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // Xử lý cập nhật mục tiến độ
    if (isset($_POST['update_item'])) {
        $item_id = intval($_POST['item_id'] ?? 0);
        $status = htmlspecialchars(trim($_POST['status'] ?? ''));
        $notes = htmlspecialchars(trim($_POST['notes'] ?? ''));

        if ($item_id > 0 && !empty($status)) {
            if (updateProgressItem($conn, $item_id, $status, $notes)) {
                $_SESSION['message'] = "<p style='color:green; text-align:center;'>Đã cập nhật tiến độ thành công!</p>";
            } else {
                $_SESSION['message'] = "<p style='color:red; text-align:center;'>Có lỗi khi cập nhật tiến độ. Vui lòng thử lại.</p>";
            }
        } else {
            $_SESSION['message'] = "<p style='color:orange; text-align:center;'>Thông tin cập nhật không hợp lệ.</p>";
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // Xử lý xóa mục tiến độ
    if (isset($_POST['delete_item'])) {
        $item_id = intval($_POST['item_id'] ?? 0);
        if ($item_id > 0) {
            if (deleteProgressItem($conn, $item_id)) {
                $_SESSION['message'] = "<p style='color:green; text-align:center;'>Đã xóa mục tiến độ thành công!</p>";
            } else {
                $_SESSION['message'] = "<p style='color:red; text-align:center;'>Có lỗi khi xóa mục tiến độ. Vui lòng thử lại.</p>";
            }
        } else {
            $_SESSION['message'] = "<p style='color:orange; text-align:center;'>Mục tiến độ không hợp lệ để xóa.</p>";
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
   }

// Lấy tất cả các mục tiến độ của người dùng hiện tại để hiển thị
$progress_items = fetchProgressItems($conn, $current_user_id);

// Đóng kết nối database
$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #e0f7e9;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .container {
            max-width: 900px;
            margin: 20px auto;
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }
        .h2{
            text-align: center;
            margin-bottom: 20px;
            color: #2e7d32;
        }
        .message {
            margin-bottom: 20px;
            padding: 10px;
            border-radius: 8px;
            text-align: center;
        }
        .message p{
            margin: 0;
        }
        form{
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #a5d6a7;
            border-radius: 8px;
            background-color: #f0fdf5;
        }
        label{
            font-weight: bold;
            display: block;
            margin-bottom: 8px;
        }
        input[type="text"],select,textarea{
            width: 70%;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 1em;
        }
        textarea{
            resize: vertical;
            min-height: 60px;
        }
        button {
            padding: 10px 20px;
            color: white;
            font-size: 1em;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-right: 10px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        button.add_btn{
            background-color: #2e7d32;
        }
        button.add_btn:hover{
            background-color: #1b5e20;
            transform: scale(1.05);
        }
        button.update-btn{
            background-color: #1976d2;
        }
         button.update-btn:hover{
            background-color: #1565c0;
            transform: scale(1.05);
         }
        button.delete-btn{
            background-color: #d32f2f;
            transform: scale(1.05);
        }
        button.delete-btn:hover{
            background-color: #b71c1c;
            transform: scale(1.05);
        }
        table{
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th,td{
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
            vertical-align: top;

        }
        th{
            background-color: #4CAF50;
            color: white;
            text-align: center;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        tr:hover {
            background-color: #e6ffe6;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .action-buttons button {
            padding: 8px 12px;
            font-size: 0.9em;
            margin-right: 0;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 30px;
            font-size: 1.1em;
        }
        .back-link{
            color: #007bff;
            text-decoration: none;
            font-weight: bold;
        }
        .back-link a:hover{
            text-decoration: underline;
        }
        .notes-column-content{
            display: flex;
            flex-direction: column;/* Sắp xếp các phần tử con theo chiều dọc */
            align-items: flex-start; /* Quan trọng: Căn trái toàn bộ nội dung trong cột ghi chú */
            width: 100%;/* Đảm bảo chiếm đủ chiều rộng ô */
        }
        /* css cho ghi chú và cập nhật */
        .notes-display{
            white-space: pre-wrap; /** hiển thị xuống dòng và giữ định dạng */
            word-wrap: break-word; /* Ngắt chữ khi quá dài */
            min-height: 20px; /* Đảm bảo có chiều cao tối thiểu */
             margin-bottom: 5px; /* Khoảng cách giữa ghi chú và nút sửa */
            text-align: left; /* Đảm bảo text trong display box căn trái */
            width: 100%; /* Chiếm toàn bộ chiều rộng có thể */
        }
        .notes-edit-form {
            display: flex;
            flex-direction: column;
            gap: 5px;
            margin-top: 10px;
        }
        .notes-edit-form textarea{
            margin-bottom: 5px;
            width: calc(100%-10%);
            padding: 5px;
        }
        .notes-edit-form button{
            align-self: flex-end;/* căn nút lưu cập nhật sang phải */
            margin-right: 0;/*bỏ margin right mặc đinh */
        }
        .hidden{
            display: none !important;
        }
        .status-select-wrapper{
            /*giúp giữ select ko bị quá nhỏ */
            min-width: 120px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Kiểm tra tiến độ học tập</h2>
        <?php echo $display_message;?><!--hiển thị thong báo-->
        <h3>Thêm tiến độ mới</h3>
        <form action="" method="post">
            <label for="">Mô tả mục tiêu/kỹ năng cần theo dõi</label>
            <input type="text" name="new_item_description" id="new_item_description" placeholder="Ví dụ: lập trình javascrip" required>
            <button type="submit" name="add_item" class="add_btn">Thêm mới</button>
        </form>
        <h3>Tiến độ hiện tại của bạn</h3>
         <?php if (!empty($progress_items)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Mô tả</th>
                        <th>Trạng thái</th>
                        <th>Ngày bắt đầu</th>
                        <th>Ngày hoàn thành</th>
                        <th>Ghi chú</th>
                        <th colspan="2">Hành động</th>
                    </tr>
                </thead>
                 <tbody>
                    <?php foreach ($progress_items as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['roadmap_item_description']); ?></td>
                            <td>
                                <form action="" method="post" class="status-update-form">
                                    <input type="hidden" name="item_id" value="<?php echo htmlspecialchars($item['id']); ?>">
                                    <input type="hidden" name="notes" value="<?php echo htmlspecialchars($item['notes'] ?? ''); ?>">
                                    <div class="status-select-wrapper">
                                        <select name="status">
                                            <option value="not_started" <?php if (($item['status'] ?? '') == 'not_started') echo 'selected'; ?>>Chưa bắt đầu</option>
                                            <option value="in_progress" <?php if (($item['status'] ?? '') == 'in_progress') echo 'selected'; ?>>Đang tiến hành</option>
                                            <option value="completed" <?php if (($item['status'] ?? '') == 'completed') echo 'selected'; ?>>Đã hoàn thành</option>
                                        </select>
                                        <button type="submit" name="update_item" class="update-btn">Cập nhật trạng thái</button>
                                    </div>
                                    </form>
                            </td>
                            <td><?php echo htmlspecialchars($item['start_date']); ?></td>
                            <td><?php echo htmlspecialchars($item['completion_date'] ?? 'N/A'); ?></td>
                            <td>
                                <div class="notes-column-content">
                                    <div id="notes_display_<?php echo $item['id']; ?>" class="notes-display">
                                        <?php echo nl2br(htmlspecialchars($item['notes'] ?? 'Chưa có ghi chú')); ?>
                                    </div>

                                    <form method="post" class="notes-edit-form hidden" id="notes_form_<?php echo $item['id']; ?>">
                                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($item['status'] ?? ''); ?>">
                                        <textarea name="notes" id="notes_textarea_<?php echo $item['id']; ?>" rows="3"><?php echo htmlspecialchars($item['notes'] ?? ''); ?></textarea>
                                        <button type="submit" name="update_item" class="update-btn">Lưu cập nhật</button>
                                    </form>

                                    <button type="button" onclick="toggleNotesEdit(<?php echo $item['id']; ?>)" class="update-btn" id="edit_button_<?php echo $item['id']; ?>">Sửa ghi chú</button>
                                </div>
                            </td>
                            <td>
                                <form method="post" onsubmit="return confirm('Bạn có chắc chắn muốn xóa mục này?');">
                                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" name="delete_item" class="delete-btn">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <p style="text-align: center; color: #777;">Bạn chưa có mục tiêu tiến độ nào. Hãy cập nhật mới ở bên trên</p>
            <?php endif;?>
            <div class="back-link">
                <a href="Study_navigator.php">Quay lại Study Navigator AI</a>
            </div>
    </div>
    <script>
        function toggleNotesEdit(itemId) {
            const displayDiv = document.getElementById('notes_display_' + itemId);
            const editForm = document.getElementById('notes_form_' + itemId);
            const editButton = document.getElementById('edit_button_' + itemId);

            if (displayDiv.classList.contains('hidden')) {
                // Nếu đang ở chế độ sửa, chuyển về chế độ hiển thị
                displayDiv.classList.remove('hidden');
                editForm.classList.add('hidden');
                editButton.textContent = 'Sửa ghi chú';
            } else {
                // Nếu đang ở chế độ hiển thị, chuyển về chế độ sửa
                displayDiv.classList.add('hidden');
                editForm.classList.remove('hidden');
                editButton.textContent = 'Hủy sửa'; // Đổi chữ nút thành "Hủy sửa"
            }
        }
    </script>
</body>
</html>