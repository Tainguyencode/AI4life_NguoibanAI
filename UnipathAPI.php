<?php
function callDeepSeekChatHistory($chat_history, $model) {
    $api_key = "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";
    $url = "https://openrouter.ai/api/v1/chat/completions";
    
    // cấu trúc gửi tới AI 
    $data = [
        "model" => $model,
        "messages" => $chat_history,
        "temperature" => 0.7,
        "stream" => false
    ];
    
    // thiết lập headers để xác thực API key và định dạng Json
    $headers = [
        "Content-Type: application/json",
        "Authorization: Bearer $api_key"
    ];

    // khởi tạo cấu hình CURL để gửi post request tới API
    $ch = curl_init($url);
    if ($ch === false) {
        return "Lỗi: Không thể khởi tạo CURL";
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_TIMEOUT => 30, // Thêm timeout để tránh treo
        CURLOPT_SSL_VERIFYPEER => false // Có thể cần thiết trên localhost nếu không có cert
    ]);

    // thực hiện gửi và nhận kết quả
    $result = curl_exec($ch);
    
    if (curl_errno($ch)) {
        $error_msg = curl_error($ch);
        curl_close($ch);
        return "Lỗi CURL: " . $error_msg;
    }

    curl_close($ch);

    // Phân tích phản hồi
    if (!$result) {
        return "Không có phản hồi từ máy chủ AI";
    }

    $response = json_decode($result, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        return "Lỗi định dạng phản hồi AI: " . json_last_error_msg();
    }

    if (is_array($response) && isset($response["choices"][0]["message"]["content"])) {
        return $response["choices"][0]["message"]["content"];
    }

    // Xử lý thông báo lỗi từ OpenRouter nếu có
    if (isset($response['error']['message'])) {
        return "Lỗi từ AI: " . $response['error']['message'];
    }

    return "Lỗi không xác định khi kết nối tới AI";
}
?>
