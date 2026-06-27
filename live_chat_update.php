<?php
// ملف تحديث الدردشة المباشرة (AJAX)
require_once 'includes/config.php';

// التحقق مما إذا كان المستخدم مسجل الدخول
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

// التحقق من وجود معرف الجلسة
if (!isset($_GET['session_id']) || empty($_GET['session_id'])) {
    echo json_encode(['success' => false, 'message' => 'معرف الجلسة مطلوب']);
    exit;
}

$session_id = intval($_GET['session_id']);
$user_id = $_SESSION['user_id'];
$is_admin = isAdmin();

try {
    // التحقق من وجود الجلسة وأن المستخدم لديه حق الوصول إليها
    if ($is_admin) {
        $stmt = $conn->prepare("SELECT * FROM chat_sessions 
                                WHERE session_id = :session_id AND status = 'active'");
    } else {
        $stmt = $conn->prepare("SELECT * FROM chat_sessions 
                                WHERE session_id = :session_id AND user_id = :user_id AND status = 'active'");
        $stmt->bindParam(':user_id', $user_id);
    }
    
    $stmt->bindParam(':session_id', $session_id);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        echo json_encode(['success' => false, 'message' => 'جلسة غير صالحة']);
        exit;
    }
    
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // استرجاع رسائل الدردشة
    $stmt = $conn->prepare("SELECT cm.*, u.username, u.user_type 
                            FROM chat_messages cm 
                            JOIN users u ON cm.sender_id = u.user_id 
                            WHERE (cm.sender_id = :user_id1 AND cm.receiver_id = :user_id2) 
                            OR (cm.sender_id = :user_id2 AND cm.receiver_id = :user_id1) 
                            ORDER BY cm.created_at ASC");
    
    if ($is_admin) {
        $stmt->bindParam(':user_id1', $session['user_id']);
        $stmt->bindParam(':user_id2', $session['admin_id']);
    } else {
        $stmt->bindParam(':user_id1', $user_id);
        $stmt->bindParam(':user_id2', $session['admin_id']);
    }
    
    $stmt->execute();
    $chat_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // تحديث حالة القراءة للرسائل المستلمة
    if ($is_admin) {
        $stmt = $conn->prepare("UPDATE chat_messages SET is_read = 1 
                                WHERE receiver_id = :admin_id AND sender_id = :user_id");
        $stmt->bindParam(':admin_id', $session['admin_id']);
        $stmt->bindParam(':user_id', $session['user_id']);
    } else {
        $stmt = $conn->prepare("UPDATE chat_messages SET is_read = 1 
                                WHERE receiver_id = :user_id AND sender_id = :admin_id");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':admin_id', $session['admin_id']);
    }
    
    $stmt->execute();
    
    // إنشاء HTML للرسائل
    $html = '';
    
    if (empty($chat_messages)) {
        $html = '<div class="text-center text-muted my-5">
                    <i class="fas fa-comments fa-3x mb-3"></i>
                    <p>ابدأ المحادثة الآن!</p>
                </div>';
    } else {
        foreach ($chat_messages as $message) {
            $html .= '<div class="chat-message ' . ($message['sender_id'] == $user_id ? 'chat-message-sender' : 'chat-message-receiver') . '">
                        <div class="chat-message-content">
                            ' . nl2br(htmlspecialchars($message['message_text'])) . '
                        </div>
                        <div class="chat-message-meta">
                            ' . date('H:i', strtotime($message['created_at']));
            
            if ($message['is_read'] && $message['sender_id'] == $user_id) {
                $html .= ' <i class="fas fa-check-double ms-1 text-primary"></i>';
            } elseif ($message['sender_id'] == $user_id) {
                $html .= ' <i class="fas fa-check ms-1"></i>';
            }
            
            $html .= '</div>
                    </div>';
        }
    }
    
    echo json_encode(['success' => true, 'html' => $html]);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()]);
}
?>
