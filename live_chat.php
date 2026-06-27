<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام دعم العملاء - الدردشة المباشرة</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- شريط التنقل -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">نظام دعم العملاء</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">الرئيسية</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="faq.php">الأسئلة الشائعة</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="inquiries.php">استفساراتي</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="new_inquiry.php">استفسار جديد</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="live_chat.php">الدردشة المباشرة</a>
                        </li>
                        <?php if (isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="admin/index.php">لوحة التحكم</a>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                <div class="d-flex">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <span class="navbar-text mx-3">
                            مرحباً، <?php echo htmlspecialchars($_SESSION['username']); ?>
                        </span>
                        <a href="logout.php" class="btn btn-outline-light">تسجيل الخروج</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline-light me-2">تسجيل الدخول</a>
                        <a href="register.php" class="btn btn-light">إنشاء حساب</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <div class="container mt-5">
        <?php
        // تضمين ملف الإعدادات
        require_once 'includes/config.php';
        
        // التحقق مما إذا كان المستخدم مسجل الدخول
        if (!isLoggedIn()) {
            redirect('login.php');
        }
        
        // الحصول على معرف المستخدم من الجلسة
        $user_id = $_SESSION['user_id'];
        $is_admin = isAdmin();
        
        // استعلام لاسترداد جلسات الدردشة النشطة
        try {
            if ($is_admin) {
                // إذا كان المستخدم مشرفًا، استرجع جميع جلسات الدردشة
                $stmt = $conn->prepare("SELECT cs.*, u.username, u.full_name 
                                        FROM chat_sessions cs 
                                        JOIN users u ON cs.user_id = u.user_id 
                                        WHERE cs.status = 'active' 
                                        ORDER BY cs.started_at DESC");
            } else {
                // إذا كان المستخدم عاديًا، استرجع جلسات الدردشة الخاصة به فقط
                $stmt = $conn->prepare("SELECT cs.*, u.username, u.full_name 
                                        FROM chat_sessions cs 
                                        JOIN users u ON cs.admin_id = u.user_id 
                                        WHERE cs.user_id = :user_id AND cs.status = 'active' 
                                        ORDER BY cs.started_at DESC");
                $stmt->bindParam(':user_id', $user_id);
            }
            
            $stmt->execute();
            $chat_sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // إذا كان المستخدم عاديًا ولا توجد جلسات دردشة نشطة، قم بإنشاء جلسة جديدة
            if (!$is_admin && empty($chat_sessions)) {
                // استرجع مشرفًا متاحًا
                $stmt = $conn->prepare("SELECT user_id FROM users WHERE user_type = 'admin' LIMIT 1");
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
                    $admin_id = $admin['user_id'];
                    
                    // إنشاء جلسة دردشة جديدة
                    $stmt = $conn->prepare("INSERT INTO chat_sessions (user_id, admin_id) VALUES (:user_id, :admin_id)");
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->bindParam(':admin_id', $admin_id);
                    $stmt->execute();
                    
                    // استرجاع معلومات الجلسة المنشأة حديثًا
                    $session_id = $conn->lastInsertId();
                    
                    $stmt = $conn->prepare("SELECT cs.*, u.username, u.full_name 
                                            FROM chat_sessions cs 
                                            JOIN users u ON cs.admin_id = u.user_id 
                                            WHERE cs.session_id = :session_id");
                    $stmt->bindParam(':session_id', $session_id);
                    $stmt->execute();
                    $chat_sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
            }
            
            // إذا تم تحديد جلسة دردشة، استرجع رسائلها
            $active_session = null;
            $chat_messages = [];
            
            if (isset($_GET['session_id']) && !empty($_GET['session_id'])) {
                $session_id = intval($_GET['session_id']);
                
                // التحقق من وجود الجلسة وأن المستخدم لديه حق الوصول إليها
                if ($is_admin) {
                    $stmt = $conn->prepare("SELECT cs.*, u.username as user_username, u.full_name as user_full_name, 
                                            a.username as admin_username, a.full_name as admin_full_name 
                                            FROM chat_sessions cs 
                                            JOIN users u ON cs.user_id = u.user_id 
                                            JOIN users a ON cs.admin_id = a.user_id 
                                            WHERE cs.session_id = :session_id AND cs.status = 'active'");
                } else {
                    $stmt = $conn->prepare("SELECT cs.*, u.username as user_username, u.full_name as user_full_name, 
                                            a.username as admin_username, a.full_name as admin_full_name 
                                            FROM chat_sessions cs 
                                            JOIN users u ON cs.user_id = u.user_id 
                                            JOIN users a ON cs.admin_id = a.user_id 
                                            WHERE cs.session_id = :session_id AND cs.user_id = :user_id AND cs.status = 'active'");
                    $stmt->bindParam(':user_id', $user_id);
                }
                
                $stmt->bindParam(':session_id', $session_id);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    $active_session = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // استرجاع رسائل الدردشة
                    $stmt = $conn->prepare("SELECT cm.*, u.username, u.user_type 
                                            FROM chat_messages cm 
                                            JOIN users u ON cm.sender_id = u.user_id 
                                            WHERE (cm.sender_id = :user_id1 AND cm.receiver_id = :user_id2) 
                                            OR (cm.sender_id = :user_id2 AND cm.receiver_id = :user_id1) 
                                            ORDER BY cm.created_at ASC");
                    
                    if ($is_admin) {
                        $stmt->bindParam(':user_id1', $active_session['user_id']);
                        $stmt->bindParam(':user_id2', $active_session['admin_id']);
                    } else {
                        $stmt->bindParam(':user_id1', $user_id);
                        $stmt->bindParam(':user_id2', $active_session['admin_id']);
                    }
                    
                    $stmt->execute();
                    $chat_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    // تحديث حالة القراءة للرسائل المستلمة
                    if ($is_admin) {
                        $stmt = $conn->prepare("UPDATE chat_messages SET is_read = 1 
                                                WHERE receiver_id = :admin_id AND sender_id = :user_id");
                        $stmt->bindParam(':admin_id', $active_session['admin_id']);
                        $stmt->bindParam(':user_id', $active_session['user_id']);
                    } else {
                        $stmt = $conn->prepare("UPDATE chat_messages SET is_read = 1 
                                                WHERE receiver_id = :user_id AND sender_id = :admin_id");
                        $stmt->bindParam(':user_id', $user_id);
                        $stmt->bindParam(':admin_id', $active_session['admin_id']);
                    }
                    
                    $stmt->execute();
                }
            } elseif (!empty($chat_sessions)) {
                // إذا لم يتم تحديد جلسة ولكن توجد جلسات متاحة، استخدم الجلسة الأولى
                $session_id = $chat_sessions[0]['session_id'];
                redirect("live_chat.php?session_id=$session_id");
            }
            
            // معالجة إرسال رسالة جديدة
            if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['message_text']) && isset($_POST['session_id'])) {
                $message_text = cleanInput($_POST['message_text']);
                $session_id = intval($_POST['session_id']);
                
                if (empty($message_text)) {
                    $error = 'يرجى إدخال نص الرسالة';
                } else {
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
                    
                    if ($stmt->rowCount() > 0) {
                        $session = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        // تحديد المرسل والمستقبل
                        $sender_id = $user_id;
                        $receiver_id = $is_admin ? $session['user_id'] : $session['admin_id'];
                        
                        // إدراج الرسالة الجديدة
                        $stmt = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message_text) 
                                                VALUES (:sender_id, :receiver_id, :message_text)");
                        $stmt->bindParam(':sender_id', $sender_id);
                        $stmt->bindParam(':receiver_id', $receiver_id);
                        $stmt->bindParam(':message_text', $message_text);
                        $stmt->execute();
                        
                        // إعادة تحميل الصفحة لعرض الرسالة الجديدة
                        redirect("live_chat.php?session_id=$session_id");
                    }
                }
            }
        } catch(PDOException $e) {
            echo displayError('حدث خطأ أثناء استرداد بيانات الدردشة: ' . $e->getMessage());
        }
        ?>
        
        <div class="row">
            <div class="col-md-12">
                <h1 class="mb-4">الدردشة المباشرة</h1>
                
                <?php if (empty($chat_sessions) && !$is_admin): ?>
                    <div class="alert alert-info">
                        لا يوجد مشرفون متاحون حاليًا للدردشة. يرجى المحاولة لاحقًا أو إرسال استفسار عبر نظام التذاكر.
                    </div>
                    <div class="text-center mt-4">
                        <a href="new_inquiry.php" class="btn btn-primary">
                            <i class="fas fa-ticket-alt me-2"></i>إرسال استفسار جديد
                        </a>
                    </div>
                <?php elseif (empty($chat_sessions) && $is_admin): ?>
                    <div class="alert alert-info">
                        لا توجد جلسات دردشة نشطة حاليًا.
                    </div>
                <?php else: ?>
                    <div class="chat-container">
                        <!-- قائمة جلسات الدردشة -->
                        <div class="chat-sidebar">
                            <div class="p-3 bg-light border-bottom">
                                <h5 class="mb-0">
                                    <?php echo $is_admin ? 'المحادثات النشطة' : 'محادثاتي'; ?>
                                </h5>
                            </div>
                            <div class="list-group list-group-flush">
                                <?php foreach ($chat_sessions as $session): ?>
                                    <a href="live_chat.php?session_id=<?php echo $session['session_id']; ?>" class="list-group-item list-group-item-action <?php echo (isset($active_session) && $active_session['session_id'] == $session['session_id']) ? 'active' : ''; ?>">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">
                                                <?php echo $is_admin ? htmlspecialchars($session['full_name']) : 'مشرف الدعم'; ?>
                                            </h6>
                                            <small>
                                                <?php echo date('H:i', strtotime($session['started_at'])); ?>
                                            </small>
                                        </div>
                                        <small>
                                            <?php echo date('Y-m-d', strtotime($session['started_at'])); ?>
                                        </small>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- منطقة الدردشة الرئيسية -->
                        <div class="chat-main">
                            <?php if (isset($active_session)): ?>
                                <!-- رأس الدردشة -->
                                <div class="chat-header">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0">
                                            <?php echo $is_admin ? htmlspecialchars($active_session['user_full_name']) : 'مشرف الدعم: ' . htmlspecialchars($active_session['admin_full_name']); ?>
                                        </h5>
                                        <div>
                                            <span class="badge bg-success">متصل</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- رسائل الدردشة -->
                                <div class="chat-messages" id="chatMessages">
                                    <?php if (empty($chat_messages)): ?>
                                        <div class="text-center text-muted my-5">
                                            <i class="fas fa-comments fa-3x mb-3"></i>
                                            <p>ابدأ المحادثة الآن!</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($chat_messages as $message): ?>
                                            <div class="chat-message <?php echo $message['sender_id'] == $user_id ? 'chat-message-sender' : 'chat-message-receiver'; ?>">
                                                <div class="chat-message-content">
                                                    <?php echo nl2br(htmlspecialchars($message['message_text'])); ?>
                                                </div>
                                                <div class="chat-message-meta">
                                                    <?php echo date('H:i', strtotime($message['created_at'])); ?>
                                                    <?php if ($message['is_read'] && $message['sender_id'] == $user_id): ?>
                                                        <i class="fas fa-check-double ms-1 text-primary"></i>
                                                    <?php elseif ($message['sender_id'] == $user_id): ?>
                                                        <i class="fas fa-check ms-1"></i>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- نموذج إرسال رسالة -->
                                <div class="chat-input">
                                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" id="chatForm">
                                        <input type="hidden" name="session_id" value="<?php echo $active_session['session_id']; ?>">
                                        <div class="input-group">
                                            <input type="text" class="form-control" name="message_text" id="messageText" placeholder="اكتب رسالتك هنا..." required>
                                            <button class="btn btn-primary" type="submit">
                                                <i class="fas fa-paper-plane"></i>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            <?php else: ?>
                                <div class="text-center text-muted my-5">
                                    <i class="fas fa-comments fa-3x mb-3"></i>
                                    <p>اختر محادثة للبدء</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- تذييل الصفحة -->
    <footer class="bg-dark text-white mt-5 py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>نظام دعم العملاء</h5>
                    <p>منصة متكاملة لتقديم الدعم الفني وحل مشاكل العملاء</p>
                </div>
                <div class="col-md-3">
                    <h5>روابط سريعة</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-white">الرئيسية</a></li>
                        <li><a href="faq.php" class="text-white">الأسئلة الشائعة</a></li>
                        <li><a href="login.php" class="text-white">تسجيل الدخول</a></li>
                        <li><a href="register.php" class="text-white">إنشاء حساب</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>تواصل معنا</h5>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-white"><i class="fab fa-facebook me-2"></i>فيسبوك</a></li>
                        <li><a href="#" class="text-white"><i class="fab fa-twitter me-2"></i>تويتر</a></li>
                        <li><a href="#" class="text-white"><i class="fab fa-instagram me-2"></i>انستغرام</a></li>
                    </ul>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p class="mb-0">جميع الحقوق محفوظة &copy; <?php echo date('Y'); ?> نظام دعم العملاء</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
    <script>
        // تمرير إلى أسفل منطقة الدردشة
        document.addEventListener('DOMContentLoaded', function() {
            const chatMessages = document.getElementById('chatMessages');
            if (chatMessages) {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
        });
        
        // تحديث الدردشة كل 10 ثوانٍ
        setInterval(function() {
            const sessionId = new URLSearchParams(window.location.search).get('session_id');
            if (sessionId) {
                fetch(`live_chat_update.php?session_id=${sessionId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.html) {
                            document.getElementById('chatMessages').innerHTML = data.html;
                            document.getElementById('chatMessages').scrollTop = document.getElementById('chatMessages').scrollHeight;
                        }
                    })
                    .catch(error => console.error('Error updating chat:', error));
            }
        }, 10000);
    </script>
</body>
</html>
