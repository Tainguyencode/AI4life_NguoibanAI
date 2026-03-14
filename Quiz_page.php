<?php
    session_start();

        // Đảm bảo người dùng đã đăng nhập
        if (!isset($_SESSION["user_id"])) {
            header("Location: login.php");
            exit();
        }

        include "Account.php";          // Chứa kết nối database ($conn)
        include "Data_handler_study.php"; // Chứa các hàm fetchCompletedSubjects
        include "UnipathAPI.php";         // Chứa hàm callDeepSeekChatHistory
        $current_user_id = $_SESSION["user_id"];
        $display_message = '';
        $subject_name = '';
        //-- quản lý trạng thái bài kiểm tra--
        // khởi tạo trạng thái bài kiểm tra nếu chưa có trong session
        if(!isset($_SESSION['quiz_state'])){
             $_SESSION['quiz_state'] = [
        'questions' => [], // Mảng chứa tất cả các câu hỏi và đáp án đã được AI tạo và phân tích
        'current_question_index' => 0, // Chỉ số của câu hỏi hiện tại mà người dùng đang trả lời (bắt đầu từ 0)
        'score' => 0, // Điểm số của người dùng
        'subject_id' => null, // ID của môn học hiện tại đang làm bài kiểm tra
        'quiz_active' => false // Trạng thái bài kiểm tra có đang hoạt động hay không
            ];
        }
        $quiz_state = &$_SESSION['quiz_state']; // Gán tham chiếu để dễ dàng truy cập và thay đổi
        // lấy thông tin từ session nếu có
        if(isset($_SESSION['message'])){
            $display_message=$_SESSION['message'];
            unset($_SESSION['message']);
        }
        // xử lý khi người dùng yêu cầu tạo 1 môn cụ thể
        if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['subject_id'])) {
        $requested_subject_id = (int)$_GET['subject_id'];
        // Nếu đang bắt đầu một bài kiểm tra mới cho môn khác hoặc chưa có bài nào đang hoạt động
            if ($quiz_state['subject_id'] !== $requested_subject_id || !$quiz_state['quiz_active']) {
                // Reset trạng thái bài kiểm tra cho bài mới
                $quiz_state = [
                'questions' => [],
                'current_question_index' => 0,
                'score' => 0,
                'subject_id' => $requested_subject_id,
                'quiz_active' => true // Kích hoạt trạng thái bài kiểm tra
        ];

        // Lấy thông tin môn học từ database
        $completed_subjects = fetchCompletedSubjects($conn, $current_user_id);
        $selected_subject = null;
        foreach ($completed_subjects as $subject) {
            if ($subject['id'] == $requested_subject_id) {
                $selected_subject = $subject;
                break;
            }
        }
      if ($selected_subject) {
            $subject_name = htmlspecialchars($selected_subject['subject_name']);
            $notes = htmlspecialchars($selected_subject['notes']);
            // xây đựng câu hỏi
            $prompt = "Tạo 1 bài kiểm tra trắc nghiệm (gồm 20 câu hỏi) về môn học'" . $subject_name . "'. "; // Thêm dấu cách
            if (!empty($notes)) {
                $prompt .= " Dưới đây là một số ghi chú liên quan đến môn học: " . $notes . ". ";
            }
            $prompt .= "Mỗi câu hỏi có 4 lựa chọn (A, B, C, D) và chỉ ra đáp án đúng.Format là: 'Câu 1: [Nội dung câu hỏi]\nA. [Lựa chọn A]\nB. [Lựa chọn B]\nC. [Lựa chọn C]\nD. [Lựa chọn D]\nĐáp án đúng: [A/B/C/D]'.";
            // Gọi API để tạo câu hỏi
            $chat_history = [
                ["role" => "system", "content" => "Bạn là một trợ lý tạo bài kiểm tra cho học sinh."],
                ["role" => "user", "content" => $prompt]
            ];
            $response = callDeepSeekChatHistory($chat_history, "deepseek/deepseek-chat-v3-0324:free");
            if ($response) {
                // PHẦN QUAN TRỌNG: Phân tích phản hồi của AI thành một mảng các đối tượng câu hỏi
                $parsed_questions = parseQuizResponse($response);
                if (!empty($parsed_questions)) {
                    $quiz_state['questions'] = $parsed_questions; // Lưu các câu hỏi đã phân tích vào session
                } else {
                    $_SESSION['message'] = "<p style='color:red; text-align:center;'>Không thể phân tích bài kiểm tra từ AI. Vui lòng thử lại.</p>";
                    $quiz_state['quiz_active'] = false; // Dừng bài kiểm tra nếu phân tích thất bại
                }
            } else {
                $_SESSION['message'] = "<p style='color:red; text-align:center;'>Không thể tạo bài kiểm tra. Vui lòng thử lại.</p>";
                $quiz_state['quiz_active'] = false; // Dừng bài kiểm tra nếu gọi AI thất bại
            }
        } else {
            $_SESSION['message'] = "<p style='color:red; text-align:center;'>Không tìm thấy môn học để tạo bài kiểm tra.</p>";
            $quiz_state['quiz_active'] = false;
        }
        } else {
            // Nếu subject_id là giống nhau và quiz đang hoạt động, tiếp tục bài kiểm tra hiện có
            // Cần cập nhật subject_name cho hiển thị
            $completed_subjects = fetchCompletedSubjects($conn, $current_user_id);
            foreach ($completed_subjects as $subject) {
                if ($subject['id'] == $quiz_state['subject_id']) {
                    $subject_name = htmlspecialchars($subject['subject_name']);
                    break;
                }
            }
        }
        }
        // Xử lý khi người dùng gửi câu trả lời (POST request)
        elseif ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_answer'])) {
            if ($quiz_state['quiz_active'] && !empty($quiz_state['questions'])) {
                $current_index = $quiz_state['current_question_index'];
                if (isset($quiz_state['questions'][$current_index])) {
                    $current_question = $quiz_state['questions'][$current_index];
                    $user_answer = isset($_POST['user_answer']) ? strtoupper(trim($_POST['user_answer'])) : '';
                    $correct_answer = strtoupper(trim($current_question['correct_answer']));

                    if ($user_answer === $correct_answer) {
                        $_SESSION['message'] = "<p style='color:green; text-align:center;'>Đúng rồi! Câu trả lời chính xác.</p>";
                        $quiz_state['score']++; // Tăng điểm nếu đúng
                    } else {
                        $_SESSION['message'] = "<p style='color:red; text-align:center;'>Sai rồi. Đáp án đúng là: " . $correct_answer . ".</p>";
                    }

                    $quiz_state['current_question_index']++; // Chuyển sang câu hỏi tiếp theo
                        }
                    }
                    // Chuyển hướng lại trang để hiển thị câu hỏi tiếp theo hoặc kết quả cuối cùng
                    header("Location: " . $_SERVER['PHP_SELF'] . "?subject_id=" . $quiz_state['subject_id']);
                    exit();
                } 
                // Trường hợp không có subject_id và không có quiz đang hoạt động (ví dụ: truy cập trực tiếp lần đầu)
                elseif (!isset($_GET['subject_id']) && !$quiz_state['quiz_active']) {
                    $_SESSION['message'] = "<p style='color:blue; text-align:center;'>Chọn một môn học để tạo bài kiểm tra.</p>";
                }
                
                if(isset($_SESSION['message'])){
                    $display_message = $_SESSION['message'];
                    unset($_SESSION['message']);
                }

                // --- Hàm quan trọng để phân tích phản hồi của AI ---
               // --- Hàm quan trọng để phân tích phản hồi của AI ---
                function parseQuizResponse($ai_response) {
                    $questions = [];
                    // Tách phản hồi theo mẫu "Câu X:"
                    // Sử dụng PREG_SPLIT_NO_EMPTY để loại bỏ các phần tử rỗng
                    // Sử dụng PREG_SPLIT_DELIM_CAPTURE để giữ lại phần "Câu X:" nếu cần cho việc debug, nhưng ở đây không cần thiết lắm
                    $parts = preg_split('/(Câu \d+:\s*)/', $ai_response, -1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_DELIM_CAPTURE);
                    
                    // Ghép lại các phần để mỗi phần bắt đầu với "Câu X:" chứa toàn bộ nội dung của câu hỏi đó
                    $question_blocks = [];
                    for ($i = 0; $i < count($parts); $i++) {
                        if (strpos($parts[$i], 'Câu') === 0) {
                            // Đây là tiêu đề câu hỏi, ghép với nội dung tiếp theo
                            if (isset($parts[$i+1])) {
                                $question_blocks[] = $parts[$i] . $parts[$i+1];
                                $i++; // Bỏ qua phần nội dung đã ghép
                            }
                        }
                    }

                    foreach ($question_blocks as $part) {
                        // Biểu thức chính quy mạnh mẽ hơn để bắt nội dung câu hỏi, 4 lựa chọn và đáp án đúng
                        // [\s\S]*? để khớp với bất kỳ ký tự nào, bao gồm cả xuống dòng, không tham lam
                        // \s* để khớp với bất kỳ số lượng khoảng trắng nào
                        if (preg_match('/Câu \d+:\s*([\s\S]*?)\s*A\.\s*([\s\S]*?)\s*B\.\s*([\s\S]*?)\s*C\.\s*([\s\S]*?)\s*D\.\s*([\s\S]*?)\s*Đáp án đúng:\s*([A-D])/', $part, $matches)) {
                            
                            $question_text = trim($matches[1]);
                            $options = [
                                'A' => trim($matches[2]),
                                'B' => trim($matches[3]),
                                'C' => trim($matches[4]),
                                'D' => trim($matches[5]),
                            ];
                            $correct_answer = trim($matches[6]);

                            // Kiểm tra để đảm bảo dữ liệu hợp lệ trước khi thêm vào
                            if (!empty($question_text) && !empty($options['A']) && !empty($options['B']) && !empty($options['C']) && !empty($options['D']) && !empty($correct_answer)) {
                                $questions[] = [
                                    'question_text' => $question_text,
                                    'options' => $options,
                                    'correct_answer' => $correct_answer
                                ];
                            } else {
                                // Log hoặc thông báo lỗi nếu một câu hỏi không được phân tích đầy đủ
                                error_log("Failed to parse a question block: " . $part);
                            }
                        } else {
                            // Log nếu một phần không khớp với regex
                            error_log("No regex match for part: " . $part);
                        }
                    }
                    return $questions;
                }
        $conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        body{
             background-color: #e0f7e9;
             margin: 0;
             padding: 20px;
             color: #333;
        }
        .container{
            max-width: 900px;
            margin: 20px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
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
         .quiz-section{
            background-color: #f8fdf8;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            border: 1px solid #c8e6c9;
         }
         .quiz-question{
             margin-bottom: 15px;
             padding: 10px;
             border: 1px solid #a5d6a7;
            border-radius: 8px;
            background-color: #e8f5e9;
         }
         .quiz-question strong{
            color: #2e7d32;
         } 
         .back-link{
            text-align: center;
            margin-top: 20px;
         }
         .back-link a{
            text-decoration: none;
            color: #007bff;
            font-weight: bold;
         }
         .back-link a:hover{
            text-decoration: underline;
         }
         .quiz-summary{
            text-align: center;
            padding: 20px;
            background-color: #e0ffe0;
            border: 1px solid #a0d0a0;
            border-radius: 10px;
            margin-top: 20px;
         }
         .quiz-summary h3{
            color: #2e7d32;
            margin-bottom: 10px;
         }
         .quiz-summary p{
            font-size: 1.1em; 
            font-weight: bold;
            margin-bottom: 5px;
         }
    </style>
</head>
<body>
    <div class="container">
        <h2>Bài kiểm tra ngắn về môn học:<?php echo $subject_name?></h2>
        <?php if(!empty($display_message)): ?>
            <div class="message">
                <?php echo $display_message; ?>
            </div>
        <?php endif;?>
        <div class="quiz-section">
            <?php 
            // Điều kiện để hiển thị giao diện quiz
            if (!$quiz_state['quiz_active'] || empty($quiz_state['questions'])) {
                // Hiển thị khi không có bài kiểm tra hoặc lỗi tạo/phân tích
                echo '<p style="text-align: center; color: #777;">Chưa có bài kiểm tra nào được tạo cho môn này hoặc có lỗi khi tạo. Vui lòng quay lại và thử lại.</p>';
            } elseif ($quiz_state['current_question_index'] < count($quiz_state['questions'])) {
                // Hiển thị câu hỏi hiện tại nếu bài kiểm tra đang diễn ra và chưa hết câu hỏi
                $current_question = $quiz_state['questions'][$quiz_state['current_question_index']];
                ?>
                <h3>Câu hỏi <?php echo $quiz_state['current_question_index'] + 1; ?>/<?php echo count($quiz_state['questions']); ?>:</h3>
                <form method="POST" action="">
                    <div class="quiz-question">
                        <strong><?php echo htmlspecialchars($current_question['question_text']); ?></strong>
                        <div class="quiz-options">
                            <?php foreach ($current_question['options'] as $key => $value): // Lặp qua các lựa chọn A, B, C, D ?>
                                <label>
                                    <input type="radio" name="user_answer" value="<?php echo $key; ?>" required>
                                    <?php echo htmlspecialchars($key) . ". " . htmlspecialchars($value); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <input type="hidden" name="subject_id_for_quiz" value="<?php echo $quiz_state['subject_id']; ?>">
                    <button type="submit" name="submit_answer" class="submit-button">Trả lời</button>
                </form>
            <?php 
            } else {
                // Hiển thị khi bài kiểm tra đã hoàn thành (hết câu hỏi)
                echo '<div class="quiz-summary">';
                echo '<h3>Bài kiểm tra đã hoàn thành!</h3>';
                echo '<p>Bạn đã trả lời đúng ' . $quiz_state['score'] . ' trên tổng số ' . count($quiz_state['questions']) . ' câu hỏi.</p>';
                echo '<p>Điểm của bạn: ' . ($quiz_state['score'] / count($quiz_state['questions'])) * 10 . '/10</p>';
                echo '</div>';
                $quiz_state['quiz_active'] = false; // Vô hiệu hóa quiz để có thể bắt đầu lại
            }
            ?>
        </div>
        <div class="back-link">
            <a href="Quanlyhoctap.php">Quay lại quản lý lộ trình</a>
        </div>
    </div>
</body>
</html>