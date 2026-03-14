<?php
session_start();
// Đảm bảo người dùng đã đăng nhập
    if (!isset($_SESSION["username"])) {
        header("Location: login.php");
        exit();
    }
    include "UnipathAPI.php";
    $display_message='';
    $roadmap_response = "";
    $favorite_job_input = "";
    // lấy dữu liệu người dùng từ sesion đã lưu từ career
    $user_data=$_SESSION["favorite_job_data"]??[];
    $current_username=$_SESSION['username']?? 'khách';

    // Khởi tạo lịch sử chat riêng cho tính năng lộ trình công việc yêu thích
if (!isset($_SESSION["chat_history_favorite_job"])) {
    $_SESSION["chat_history_favorite_job"] = [
        ["role" => "system", "content" => "Bạn là một trợ lý chuyên đưa ra lộ trình phát triển kỹ năng để đạt được công việc mong muốn.
                                           Hãy tập trung vào việc liệt kê các kiến thức, kỹ năng cần bổ sung, 
                                           các tài nguyên học tập và lộ trình học tập cụ thể."]
    ];
}

// Xử lý khi form được gửi
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $favorite_job_input = htmlspecialchars(trim($_POST["favorite_job_input"] ?? ''));
    
    if (isset($_POST['get_roadmap']) && !empty($favorite_job_input)) {
        // Xây dựng prompt cho AI
        $prompt = "Công việc yêu thích mà tôi muốn đạt được là: \"{$favorite_job_input}\".\n" .
                  "Hãy đưa ra một lộ trình bổ sung kiến thức và kỹ năng cụ thể, bao gồm các chủ đề cần học, 
                  tài nguyên (sách, khóa học, dự án mẫu),
                  và ước tính thời gian để tôi có thể tự tin phỏng vấn và đạt được công việc này. Lộ trình nên chi tiết, từng bước.";


        // Thêm câu hỏi của người dùng vào lịch sử chat
        $_SESSION["chat_history_favorite_job"][] = ["role" => "user", "content" => $prompt];

        // Gọi AI API
        $roadmap_response = callDeepSeekChatHistory($_SESSION["chat_history_favorite_job"], "deepseek/deepseek-r1:free");

        if ($roadmap_response) {
            $_SESSION["chat_history_favorite_job"][] = ["role" => "assistant", "content" => $roadmap_response];
            error_log("AI phản hồi thành công: " . $roadmap_response);
            $display_message = "<p style='color:green; text-align:center;'>AI đã tạo lộ trình thành công!</p>";
        } else {
            $display_message = "<p style='color:red; text-align:center;'>AI không phản hồi. Vui lòng thử lại sau.</p>";
            error_log("AI không phản hồi hoặc có lỗi từ API.");
        }
    } elseif (isset($_POST['reset_roadmap_chat'])) {
        // Reset lịch sử chat và các biến liên quan
        unset($_SESSION["chat_history_favorite_job"]);
        unset($_SESSION["favorite_job_input"]); // Xóa input cũ nếu có
        $favorite_job_input = ""; // Đặt lại input field về rỗng
        $roadmap_response = ""; // Xóa phản hồi lộ trình
        $display_message = "<p style='color:blue; text-align:center;'>Đã bắt đầu cuộc trò chuyện lộ trình mới.</p>";
    } elseif (isset($_POST['ask_more']) && !empty($favorite_job_input)) {
        $additional_question = htmlspecialchars(trim($_POST["additional_question"] ?? ''));
        if (!empty($additional_question)) {
            $_SESSION["chat_history_favorite_job"][] = ["role" => "user", "content" => $additional_question];
            $roadmap_response = callDeepSeekChatHistory($_SESSION["chat_history_favorite_job"], "deepseek/deepseek-r1:free");
            if ($roadmap_response) {
                $_SESSION["chat_history_favorite_job"][] = ["role" => "assistant", "content" => $roadmap_response];
            } else {
                $display_message = "<p style='color:red; text-align:center;'>AI không phản hồi. Vui lòng thử lại sau.</p>";
            }
        } else {
            $display_message = "<p style='color:orange; text-align:center;'>Vui lòng nhập câu hỏi để tiếp tục trò chuyện.</p>";
        }
    }
}



?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Công việc yêu thích</title>
    <style>
        *{
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body{
            width: 100%;
            margin: 0 auto;
            padding: 0;
            background-color: #e0f7e9;
            font-family: Arial, sans-serif;
        }
        form{
            background:#ffffff ;
            padding: 25px;
            border-radius: 12px;
            max-width: 800px;
            margin: 10px auto;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            background: linear-gradient(to bottom, #ffffff,#a5d6a7);
        }
        label{
            font-weight: bold;
            margin-top:15px;
            margin-bottom: 15px;
            display: block;
        }
        input[type="text"], textarea {
            width: 100%;
            padding: 15px;
            border-radius: 9px;
            border: 1px solid #ccc;
            font-size: 15px;
            margin-bottom: 15px;
            resize: vertical; /* Cho phép thay đổi kích thước theo chiều dọc */
        }
        button{
            padding: 12px 20px;
            color: white;
            font-size: 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            background-color:rgb(29, 150, 55);
            margin-right: 10px;
        }
        button:hover{
            transform: scale(1.05);
        }
        .button-group {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .button-group button {
            margin-right: 0;
        }
        .button-group a {
            margin-left: 0;
        }
        a{
            margin-left:20px ;
            text-decoration: none;
            color:#007bff;
            font-size: 18px;
        }
        a:hover{
            text-decoration: underline;
        }
        .chat-container {
            max-width: 800px;
            margin: 20px auto;
            padding: 25px;
            background: #fdfdfd;
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        .chat-history-box {
            max-height: 450px;
            overflow-y: auto;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            background-color: #f9f9f9;
        }
        .chat-message {
            margin-bottom: 15px;
            padding: 10px 15px;
            border-radius: 10px;
            line-height: 1.5;
            word-wrap: break-word;
        }
        .user-message {
            background-color: #dcf8c6;
            text-align: right;
            margin-left: 15%;
        }
        .assistant-message {
            background-color: #e6e6e6;
            text-align: left;
            margin-right: 15%;
        }
        .message-title {
            font-weight: bold;
            margin-bottom: 5px;
            color: #333;
        }
        #result {
            max-width: 700px;
            margin: 40px auto;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            background-color: #ffffff;
            border-left: 5px solid #2e7d32;
        }
        #result h3{
            color: #FA8072;
            text-align: left;
            margin-bottom: 10px;
        }
        #result p{
            white-space: pre-wrap;
            line-height: 1.6;
        }
        h2, h3{
            text-align: center;
            color: #2e7d32;
        }
        .spinner {
            border: 4px solid rgba(0, 0, 0, .1);
            border-left-color: #2e7d32;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }
        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
        .input_group{
            margin-bottom: 20px;
            position: relative;
        }
        .info-icon{
            display: inline-block;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background-color: #4caf50;
            color: white;
            text-align: center;
            line-height: 18px;
            font-size: 12px;
            cursor: help;
            position: absolute;
            right: 5px;
            top: 50%;
            font-weight: bold;
            transform: translateY(-50%);
        }
        .info-icon::before {
            content: 'i';
        }
        .info-icon[data-tooltip]:hover::after{
            content: attr(data-tooltip);
            position: absolute;
            bottom: 100%;
            left: 50%;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 15px;
            transform: translateX(-50%);
            background-color:gray;
            white-space: nowrap;
            font-size: 15px;
            z-index: 20;
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <h2>Lộ trình học tập Công việc yêu thích của ban</h2>
    <p style="text-align:center;">Chào mừng,<?php echo htmlspecialchars($current_username);?>!</p>
    <?php echo $display_message;?>

    <form action="" method="post">
        <div class="input_group">
            <label for="">Công việc yêu thích của tôi</label>
            <input type="text" name="favorite_job_input" id="favorite_job_input" 
            placeholder="Ví dụ: Kỹ sư phần mềm AI, Chuyên viên phân tích dữ liệu" required
        value="<?php echo htmlspecialchars($favorite_job_input); ?>">
             <span class="info-icon" data-tooltip="Nhập tên công việc mơ ước của bạn."></span>
        </div>
        <div class="button-group">
            <button type="submit" name="get_roadmap">Lên lộ trình</button>
            <button type="submit" name="reset_roadmap_chat" style="background-color: #f44336;" formnovalidate>Bắt đầu lộ trình mới</button>
            <a href="Career_launchpad.php">Quay lại Career Launchpad</a>
        </div>
        
         <?php if (!empty($roadmap_response)): ?>
        <div class="input_group" style="margin-top: 20px;">
            <label for="additional_question">Câu hỏi bổ sung về lộ trình (nếu có):</label>
            <input type="text" name="additional_question" id="additional_question" placeholder="Hỏi thêm về lộ trình...">
            <span class="info-icon" data-tooltip="Đặt câu hỏi để làm rõ lộ trình hoặc khám phá thêm các khía cạnh."></span>
        </div>
        <div class="button-group">
            <button type="submit" name="ask_more">Hỏi thêm</button>
        </div>
        <?php endif; ?>

        <div id="loading" style="display: none; text-align:center; margin-top: 20px;">
            <div class="spinner"></div>
            <p>Đang xử lý yêu cầu của bạn...</p>
        </div>
    </form>

    <div class="chat-container">
        <h3>Lịch sử trò chuyện về Lộ trình:</h3>
        <div class="chat-history-box">
            <?php 
            if (isset($_SESSION["chat_history_favorite_job"]) && count($_SESSION["chat_history_favorite_job"]) > 1) {
                foreach ($_SESSION["chat_history_favorite_job"] as $index => $message) {
                    if ($message["role"] !== "system") {
                        $message_class = ($message["role"] === "user") ? 'user-message' : 'assistant-message';
                        $sender_name = ($message["role"] === "user") ? 'Bạn' : 'Career Launchpad AI';
                        echo "<div class='chat-message {$message_class}'>";
                        echo "<div class='message-title'>{$sender_name}:</div>";
                        echo "<p>" . nl2br(htmlspecialchars($message["content"])) . "</p>";
                        echo "</div>";
                    }
                }
            } else {
                echo "<p style='text-align: center; color: #777;'>Nhập công việc yêu thích và nhấn 'Lên lộ trình' để nhận tư vấn.</p>";
            }
            ?>
        </div>
    </div>

    <?php if (!empty($roadmap_response)): ?>
    <div id="result">
        <h3>Phản hồi lộ trình từ AI:</h3>
        <p><?php echo nl2br(htmlspecialchars($roadmap_response)); ?></p>
    </div>
    <?php endif; ?>
    <script>
        window.onload = function() {
            var chatHistoryBox = document.querySelector('.chat-history-box');
            if (chatHistoryBox) {
                chatHistoryBox.scrollTop = chatHistoryBox.scrollHeight;
            }
            const loading = document.getElementById("loading");
            if (loading) {
                loading.style.display = "none";
            }
        };

        document.querySelector("form").addEventListener("submit", function(e) {
            const submitButton = document.activeElement;
            const loading = document.getElementById("loading");
            let favoriteJobInput = document.getElementById("favorite_job_input").value.trim();
            let additionalQuestion = document.getElementById("additional_question") ? document.getElementById("additional_question").value.trim() : "";

            if (submitButton.name === "reset_roadmap_chat") {
                loading.style.display = "block";
                return;
            }

            if (submitButton.name === "get_roadmap") {
                if (!favoriteJobInput) {
                    alert("Vui lòng nhập công việc yêu thích của bạn.");
                    e.preventDefault();
                    loading.style.display = "none";
                    return;
                }
            } else if (submitButton.name === "ask_more") {
                if (!favoriteJobInput) { // Yêu cầu favorite_job_input luôn phải có để duy trì ngữ cảnh
                    alert("Bạn cần nhập 'Công việc yêu thích' trước khi hỏi thêm.");
                    e.preventDefault();
                    loading.style.display = "none";
                    return;
                }
                if (!additionalQuestion) {
                    alert("Vui lòng nhập câu hỏi bổ sung.");
                    e.preventDefault();
                    loading.style.display = "none";
                    return;
                }
            }
            loading.style.display = "block";
        });
    </script>
</body>
</html>