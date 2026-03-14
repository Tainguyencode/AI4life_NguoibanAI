<?php
session_start();

// Nếu đã đăng nhập, chuyển hướng về trang chủ
if (isset($_SESSION["username"])) {
    header("Location: index.php");
    exit();
}

include 'Account.php'; // Kết nối database từ file Account.php

$error = "";
$success = "";

if (isset($_POST['register'])) { // Đã sửa tên nút từ 'resgister' thành 'register'
    $username = htmlspecialchars(trim($_POST['new_username']));
    $email = htmlspecialchars(trim($_POST['email']));
    $password = htmlspecialchars(trim($_POST['new_password']));

    if (empty($username) || empty($email) || empty($password)) {
        $error = "Vui lòng nhập đầy đủ thông tin";
    } else {
        // Kiểm tra username hoặc email đã tồn tại chưa
        // Sử dụng biến $conn từ Account.php
        $stmt = $conn->prepare("SELECT id FROM account WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Tên đăng nhập hoặc email đã tồn tại.";
        } else {
            // Mã hóa mật khẩu và lưu vào database
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            // Sử dụng biến $conn từ Account.php
            $stmt = $conn->prepare("INSERT INTO account (username, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $email, $hashedPassword);

            if ($stmt->execute()) {
                $_SESSION['username'] = $username;
                $_SESSION['user_id'] = $conn->insert_id; // Lưu user_id vào session cho người dùng mới đăng ký
                header("Location: index.php");
                exit;
            } else {
                $error = "Lỗi khi tạo tài khoản: " . $conn->error;
            }
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký-UniPath AI</title>
    <style>
        body{
            margin: 0 auto;
            padding: 0;
            background: linear-gradient(135deg, #e0f7e9, #a7e7a5, #d2f8d2);
            background-size: 400% 400%;/*Làm cho granfient lớn hơn khung hình */
            animation: backgroundMove 5s ease infinite alternate;/*ANimion chậm hơn, nhẹ nahngf */
        }
        @keyframes backgroundMove{
            0%{ background-position: 0% 50%;}
            50%{ background-position: 100% 50%;}
            100%{ background-position: 0% 50%;}
        }
        .main{
            max-width: 450px;
            background: linear-gradient(to bottom, #ffffff,#a5d6a7);
            margin: 50px auto;
            padding: 30px;
            background-color: #ffffff;
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
            border-radius: 10px;
            /* animition hiệu ứng nổi nhẹ liên tục */
            animation: fadeInScale 1s ease-out forwards, subtleFloat 3s ease-in-out infinite alternate;
        }
        @keyframes fadeInScale{
            from{
                opacity: 0;/* bắt đầu với độ trong suootrs bằng 0 */
                transform: scale(0.9) translateY(20px);/*bắt đầu nhỏ hơn và dịch xuống 20px */
            }
            to{
                opacity: 1;/*kết thúc độ trong suốt bằng 1 */
                transform: scale(1) translateY(0);/* trở về kích thước vị trí ban dầu */
            }
        }
        /* hiệu ứng nổi nhẹ liên tục  */
        @keyframes subtleFloat {
            0% { transform: translateY(0px);}
            50%{ transform: translateY(-5px);}/* nổi nhẹ lên 5px */
            100%{ transform:  translateY(0px);}
        }
        h1,h3{
            text-align: center;
            color: #2e7d32;
        }
        label{
            margin: 10px 15px;
            font-weight: bold;
        }
        button{
            margin-top: 20px;
            padding: 12px 20px;
            background-color:rgb(30, 103, 33);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease-out;/* Chuyển đổi mượt mà cho hiệu ứng hover và active */
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);/* bóng nhẹ nhàng */
        }
        button:hover{
            background-color: rgb(46, 125, 50);
            transform: translateY(-3px) scale(1.02);/* Nâng 3px và phóng to nhẹ */
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);/* đổ bóng mạnh hơn */
        }
        button:active{
            transform: translateY(0) scale(0.98);
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        form{
            display: flex;
            flex-direction: column;
        }
        input[type="text"],
        input[type="email"],
        input[type="password"] {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            transition: all 0.3s ease;/* Chuyển đổi mượt mà cho các hiệu ứng focus */
        }
         input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus{
            border-color: #2e7d32;
            box-shadow: 0 0 8px rgba(46, 125, 50, 0.4); /* đổ bóng nhẹ màu xanh lá */
            outline: none;/* loại bỏ viền outline mặc định của trình duyệt*/
            transform: scale(1.01);/*Phóng to ô nhập liệu */
        }
        .message{
            text-align: center;
            margin: 10px 0;
        }
        .message p{
            transition: opacity 0.5s ease-in-out;
            animation: fadeMessage 0.6s ease-out forwards;
        }
        @keyframes fadeMessage{
            from{ opacity: 0; transform: translateY(-10px);}/* Bắt đầu vô hình và dịch lên 10px */
            to{ opacity: 1; transform: translateY(0);}/* hiển thị về vị trí ban đầu */
        }
        .link{
            text-align: center;
            margin-top: 15px;
        }
        .link a{
            text-decoration: none;
            color:#2e7d32;
        }
        button:hover{
            transform: scale(1.05);
            cursor: pointer;
        }
    </style>
</head>
<body>
  <div class="main">
    <h1>Đăng ký tài khoản</h1>
    <h3>Unipath AI chào bạn</h3>

    <form action="" method="post">
        <div class="message">
        <p style="color: red;"><?php echo $error?></p>
        <p style="color: green;"><?php echo $success?></p>
        </div>
        <label for="">Tên đăng nhập:</label>
        <input type="text" name="new_username" required><br>

        <label for="">Email:</label>
        <input type="email" name="email" required><br>

        <label for="">Mật khẩu:</label>
        <input type="password" name="new_password" required><br>

        <button type="submit" name="register">Đăng ký</button>
    </form>
    <div class="link">
    <p>Bạn đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
    </div>
  </div>
</body>
</html>