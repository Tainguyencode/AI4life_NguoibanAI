<?php
// Bắt đầu hoặc tiếp tục phiên làm việc (session). Điều này rất quan trọng để lưu trữ dữ liệu riêng của người dùng như lịch sử trò chuyện.
session_start();

// Kiểm tra xem biến 'username' có được thiết lập trong phiên không. Nếu không, nghĩa là người dùng chưa đăng nhập.
if (!isset($_SESSION["username"])){
    // Chuyển hướng người dùng đến trang đăng nhập.
    header ("Location:login.php");
    // Dừng thực thi script sau khi chuyển hướng.
    exit();
}

// Bao gồm (include) tệp UnipathAPI.php, nơi có thể chứa hàm 'callDeepSeekChatHistory'.
include "UnipathAPI.php";

// Khởi tạo một chuỗi rỗng để lưu trữ phản hồi từ mô hình trò chuyện.
$response = "";

// Xác định mô hình AI được chọn. Mặc định là "deepseek/deepseek-r1:free" nếu không có mô hình nào được gửi qua POST.
$model_selected = $_POST["model"] ?? "deepseek/deepseek-r1:free";

// ---
// Xử lý các yêu cầu POST dựa trên tham số 'action'.

// Khối mã này xử lý hành động "stop" (dừng cuộc phỏng vấn).
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"]) && $_POST["action"] == "stop"){
    // Xóa toàn bộ lịch sử trò chuyện trong phiên hiện tại.
    unset($_SESSION["chat_history_cv"]);
    // Chuyển hướng về chính trang này để làm mới, tạo cảm giác bắt đầu lại từ đầu.
    header ("Location:" . $_SERVER['PHP_SELF']);
    // Dừng thực thi script.
    exit();
}

// Khối mã này xử lý hành động "start" (bắt đầu cuộc phỏng vấn).
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"]) && $_POST["action"] == "start"){
    // Khởi tạo mảng lịch sử trò chuyện trong phiên.
    // Mục đầu tiên là một tin nhắn hệ thống, hướng dẫn AI về vai trò của nó.
    $_SESSION["chat_history_cv"] = [
        ["role" => "system", "content" => "Bạn là một trợ lý hỗ trợ phỏng vấn chuyên nghiệp.
        Hãy bắt đầu buổi phỏng vấn bằng câu hỏi đầu tiên. Sau đó mỗi khi người dùng trả lời bạn cần: 
        1.Phân tích điểm mạnh, điểm yếu.
        2.Bạn sẽ đưa ra câu trả lời tốt hơn.
        3.Bạn hãy hỏi tiếp câu hỏi tiếp theo liên quan đến buổi phỏng vấn.
        4.Đưa ra link thông báo tuyển dụng.
        Luôn đảm bảo luồng câu hỏi mang tính logic phù hợp với vị trí ứng tuyển. "],
    ];
    // Thêm một tin nhắn ban đầu từ người dùng để yêu cầu AI bắt đầu phỏng vấn.
    $_SESSION["chat_history_cv"][] = ["role" => "user", "content" => "Hãy bắt đầu phỏng vấn"];
    
    // Gọi hàm 'callDeepSeekChatHistory' với lịch sử trò chuyện ban đầu để nhận phản hồi đầu tiên.
    $response = callDeepSeekChatHistory($_SESSION["chat_history_cv"], $model_selected);
    
    // Lưu phản hồi ban đầu của AI (câu hỏi phỏng vấn đầu tiên) vào phiên.
    $_SESSION["chat_history_cv"][] = ["role" => "assistant", "content" => $response];
}

// Khối mã này xử lý hành động "answer" (khi người dùng gửi câu trả lời).
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"]) && $_POST["action"] == "answer"){
    // Lấy câu trả lời của người dùng từ dữ liệu POST. Mặc định là chuỗi rỗng nếu không có.
    $answer = $_POST["answer"] ?? "";
    
    // Tiếp tục chỉ khi câu trả lời không rỗng và một phiên lịch sử trò chuyện đang tồn tại.
    if(!empty($answer) && isset($_SESSION["chat_history_cv"])){
        // Tạo một bản sao tạm thời của lịch sử trò chuyện.
        // Điều này quan trọng để thêm câu trả lời của người dùng trước khi gọi API,
        // và chỉ lưu vào lịch sử phiên nếu cuộc gọi API thành công.
        $temp_history = $_SESSION["chat_history_cv"];
        // Thêm câu trả lời hiện tại của người dùng vào lịch sử tạm thời.
        $temp_history[] = ["role" => "user", "content" => $answer]; 
        
        // Gọi API của DeepSeek với lịch sử tạm thời đã cập nhật để nhận phản hồi của AI.
        $response = callDeepSeekChatHistory($temp_history, $model_selected);

        // Nếu nhận được phản hồi hợp lệ từ AI.
        if ($response) {
            // Thêm vĩnh viễn câu trả lời của người dùng vào lịch sử trò chuyện trong phiên.
            $_SESSION["chat_history_cv"][] = ["role" => "user", "content" => $answer];
            // Thêm vĩnh viễn phản hồi của AI (phản hồi và câu hỏi tiếp theo) vào lịch sử trò chuyện trong phiên.
            $_SESSION["chat_history_cv"][] = ["role" => "assistant", "content" => $response];
        }
    }
}
?>   

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phỏng vấn AI</title>
     <style>
    *{
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body{
            width: 100%;
            margin: 50px auto;
            padding: 0;
            background-color: #e0f7e9;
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
        }
        input[type="text"]{
            width: 100%;
            padding: 15px;
            border-radius: 9px;
            border: 1px solid #ccc;
            font-size: 15px;
            transition: all 0.3s ease;
        }
          input[type="text"]:hover{
            background-color: #f1fff4;
            box-shadow:0 0 10px rgb(46, 125, 50, 0.2);
            border-color: #2e7d32;
          }
        button{
            margin: 0 30px;
            padding: 12px 20px;
            color: white;
            font-size: 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            background-color:rgb(29, 150, 55);
            transition: transform 0.2s ease, background-color 0.3s ease;

        }
        button:hover{
           transform: scale(1.1);
           opacity: 0.9;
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
        #result{
            max-width: 700px;
            margin: 40px auto;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        #result h3{
            color: #FA8072;
        }
        #result p{
             white-space: pre-wrap;
             line-height: 1.6;
        }
        h2, h3{
            text-align: center;
           color: #2e7d32;
        }
        .chat-message {
            display: flex;
            margin: 10px 0;
            max-width: 100%;
        }

            .chat-message.user {
                justify-content: flex-end;
            }

            .chat-message.assistant {
                justify-content: flex-start;
            }
            .chat-bubble {
                padding: 15px;
                border-radius: 15px;
                max-width: 70%;
                font-size: 15px;
                line-height: 1.5;
                box-shadow: 0 2px 5px rgba(0,0,0,0.1);
                white-space: pre-wrap;
            }

            .chat-bubble.user {
                background-color: #c8e6c9; /* xanh nhạt */
                color: #000;
                text-align: right;
            }

            .chat-bubble.assistant {
                background-color: #fff9c4; /* vàng nhạt */
                color: #333;
                text-align: left;
            }
         .spinner {
            border: 4px solid rgba(0, 0, 0, .1);
            border-left-color: #2e7d32; /* Màu của phần quay */
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            display: inline-block;
            vertical-align: middle;
       }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
        </style>
</head>
<body>
    <h2>Phần phỏng vấn</h2>
    <h3>Chào mừng bạn đến với phần phỏng vấn</h3>
        <?php if(!isset($_SESSION["chat_history_cv"])):?>
            <form action="" method="post">
                <input type="hidden" name="action" value="start">
                <button style="text-align: center;">Bắt đầu phỏng vấn:</button>
                <a href="index.php" style="text-align: center;">Quay lại trang chủ</a>
            </form>
        <?php else:?>
            <form action="" method="post">
                <label for="answer">Câu trả lời của bạn:</label>
                <input type="text" name="answer" placeholder="Mời bạn trả lời"
                        title="Mời bạn nhập câu trả lời rồi AI sẽ hỏi câu tiếp theo"><br><br>
                <input type="hidden" name="action" value="answer">
                <button type="submit" title="Bạn xác nhận gửi câu trả lời">Gửi câu trả lời</button>
                <button type="submit" name="action" value="stop" title="Bạn xác nhận kết thúc phỏng vấn" style="background-color:rgb(227, 101, 98);">Dừng phỏng vấn</button>
                <a href="index.php">Quay lại</a>
                <div id="loading" style="display: none; text-align:center; margin-top: 20px;">
                    <div class="spinner"></div>
                    <p>Đang tối ưu câu trả lời của bạn.....</p>
                </div>
            </form>
        <?php endif;?>
    <?php if(!empty($_SESSION["chat_history_cv"])):?>
        <div id="result">
          <h3>Lịch sử phỏng vấn:</h3>
          <?php foreach($_SESSION["chat_history_cv"] as $item): 
    $role = $item["role"];
    $content = htmlspecialchars($item["content"]);
      ?>
    <div class="chat-message <?php echo $role; ?>">
        <div class="chat-bubble <?php echo $role; ?>">
            <?php echo nl2br($content); ?>
        </div>
    </div>
<?php endforeach; ?>
           </div>
    <?php endif;?>
    <script>
        // kiểm tra dữ liệu trước khi submit
         document.querySelector("form").addEventListener("submit",function(e){
            const submitButton = document.querySelector("button[name='action'][type='submit']:focus");
            const loading=document.getElementById("loading");
         // lấy nút submit đã đc ấn
         let pressedButton=e.submitter;
         // mếu là nút dừng phỏng vấn bỏ qua
            if(pressedButton && pressedButton.name==="action" && pressedButton.value==="stop"){
                return;
            }
            
            let answer=answerInput.value.trim();

            if(!answer){
                alert("Vui lòng nhập câu trả lời trước khi gửi");
                e.preventDefault();// ngăn form submit
                loading.style.display="none";
            }else{
                  // Nếu tất cả các trường đều có dữ liệu, hiển thị loading
                   loading.style.display = "block";
            }
         });
         // Đảm bảo loading ẩn đi khi trang tải lại hoàn tất 
         window.addEventListener('load',()=>{
            const loading=document.getElementById("loading");
            if(loading){
                loading.style.display="none";
            }
         });
    </script>
</body>
</html>