<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام دعم العملاء - تفاصيل الاستفسار</title>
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
                            <a class="nav-link" href="live_chat.php">الدردشة المباشرة</a>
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
        
        // التحقق من وجود معرف الاستفسار في الطلب
        if (!isset($_GET['id']) || empty($_GET['id'])) {
            redirect('inquiries.php');
        }
        
        $inquiry_id = intval($_GET['id']);
        $user_id = $_SESSION['user_id'];
        $is_admin = isAdmin();
        
        // استعلام لاسترداد تفاصيل الاستفسار
        try {
            // إذا كان المستخدم مشرفًا، يمكنه عرض أي استفسار
            // وإلا، يمكنه فقط عرض استفساراته الخاصة
            if ($is_admin) {
                $stmt = $conn->prepare("SELECT i.*, u.username, u.full_name FROM inquiries i 
                                        JOIN users u ON i.user_id = u.user_id 
                                        WHERE i.inquiry_id = :inquiry_id");
            } else {
                $stmt = $conn->prepare("SELECT i.*, u.username, u.full_name FROM inquiries i 
                                        JOIN users u ON i.user_id = u.user_id 
                                        WHERE i.inquiry_id = :inquiry_id AND i.user_id = :user_id");
                $stmt->bindParam(':user_id', $user_id);
            }
            
            $stmt->bindParam(':inquiry_id', $inquiry_id);
            $stmt->execute();
            
            if ($stmt->rowCount() == 0) {
                redirect('inquiries.php');
            }
            
            $inquiry = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // استعلام لاسترداد المرفقات
            $stmt = $conn->prepare("SELECT * FROM attachments WHERE inquiry_id = :inquiry_id");
            $stmt->bindParam(':inquiry_id', $inquiry_id);
            $stmt->execute();
            $attachments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // استعلام لاسترداد الردود
            $stmt = $conn->prepare("SELECT r.*, u.username, u.user_type FROM responses r 
                                    JOIN users u ON r.user_id = u.user_id 
                                    WHERE r.inquiry_id = :inquiry_id 
                                    ORDER BY r.created_at ASC");
            $stmt->bindParam(':inquiry_id', $inquiry_id);
            $stmt->execute();
            $responses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // معالجة إضافة رد جديد
            if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['response_text'])) {
                $response_text = cleanInput($_POST['response_text']);
                
                if (empty($response_text)) {
                    $error = 'يرجى إدخال نص الرد';
                } else {
                    // إدراج الرد الجديد في قاعدة البيانات
                    $stmt = $conn->prepare("INSERT INTO responses (inquiry_id, user_id, response_text) 
                                            VALUES (:inquiry_id, :user_id, :response_text)");
                    $stmt->bindParam(':inquiry_id', $inquiry_id);
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->bindParam(':response_text', $response_text);
                    $stmt->execute();
                    
                    // تحديث حالة الاستفسار إذا كان المستخدم مشرفًا وتم تحديد حالة جديدة
                    if ($is_admin && isset($_POST['status']) && !empty($_POST['status'])) {
                        $status = cleanInput($_POST['status']);
                        
                        $stmt = $conn->prepare("UPDATE inquiries SET status = :status, updated_at = NOW() 
                                                WHERE inquiry_id = :inquiry_id");
                        $stmt->bindParam(':status', $status);
                        $stmt->bindParam(':inquiry_id', $inquiry_id);
                        $stmt->execute();
                        
                        // تحديث حالة الاستفسار في المتغير المحلي
                        $inquiry['status'] = $status;
                    }
                    
                    // إعادة تحميل الصفحة لعرض الرد الجديد
                    redirect("inquiry_details.php?id=$inquiry_id");
                }
            }
        } catch(PDOException $e) {
            echo displayError('حدث خطأ أثناء استرداد تفاصيل الاستفسار: ' . $e->getMessage());
        }
        ?>
        
        <div class="row">
            <div class="col-md-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">الرئيسية</a></li>
                        <li class="breadcrumb-item"><a href="inquiries.php">استفساراتي</a></li>
                        <li class="breadcrumb-item active" aria-current="page">تفاصيل الاستفسار</li>
                    </ol>
                </nav>
                
                <div class="inquiry-details">
                    <div class="d-flex justify-content-between align-items-center">
                        <h1 class="inquiry-title"><?php echo htmlspecialchars($inquiry['title']); ?></h1>
                        <div>
                            <?php
                            switch ($inquiry['status']) {
                                case 'new':
                                    echo '<span class="badge bg-info">جديد</span>';
                                    break;
                                case 'in_progress':
                                    echo '<span class="badge bg-warning text-dark">قيد المعالجة</span>';
                                    break;
                                case 'resolved':
                                    echo '<span class="badge bg-success">تم الحل</span>';
                                    break;
                                default:
                                    echo '<span class="badge bg-secondary">غير معروف</span>';
                            }
                            ?>
                        </div>
                    </div>
                    
                    <div class="inquiry-meta">
                        <div>
                            <strong>بواسطة:</strong> <?php echo htmlspecialchars($inquiry['full_name']); ?>
                        </div>
                        <div>
                            <strong>تاريخ الإنشاء:</strong> <?php echo date('Y-m-d H:i', strtotime($inquiry['created_at'])); ?>
                        </div>
                        <div>
                            <strong>آخر تحديث:</strong> <?php echo date('Y-m-d H:i', strtotime($inquiry['updated_at'])); ?>
                        </div>
                    </div>
                    
                    <div class="inquiry-description">
                        <?php echo nl2br(htmlspecialchars($inquiry['description'])); ?>
                    </div>
                    
                    <?php if (!empty($attachments)): ?>
                        <div class="mt-3">
                            <h5>المرفقات:</h5>
                            <div class="row">
                                <?php foreach ($attachments as $attachment): ?>
                                    <div class="col-md-4 mb-2">
                                        <div class="card">
                                            <div class="card-body">
                                                <h6 class="card-title">
                                                    <i class="fas fa-paperclip me-2"></i>
                                                    <?php echo htmlspecialchars($attachment['file_name']); ?>
                                                </h6>
                                                <p class="card-text">
                                                    <small class="text-muted">
                                                        النوع: <?php echo htmlspecialchars($attachment['file_type']); ?><br>
                                                        الحجم: <?php echo round($attachment['file_size'] / 1024, 2); ?> كيلوبايت
                                                    </small>
                                                </p>
                                                <a href="<?php echo htmlspecialchars($attachment['file_path']); ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                                    <i class="fas fa-download me-1"></i>تنزيل
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <h3 class="mt-4 mb-3">الردود</h3>
                
                <?php if (empty($responses)): ?>
                    <div class="alert alert-info">
                        لا توجد ردود حتى الآن.
                    </div>
                <?php else: ?>
                    <?php foreach ($responses as $response): ?>
                        <div class="response <?php echo $response['user_type'] == 'admin' ? 'response-admin' : 'response-user'; ?> mb-3">
                            <div class="response-header">
                                <div>
                                    <strong>
                                        <?php echo htmlspecialchars($response['username']); ?>
                                        <?php echo $response['user_type'] == 'admin' ? '(مشرف)' : ''; ?>
                                    </strong>
                                </div>
                                <div>
                                    <?php echo date('Y-m-d H:i', strtotime($response['created_at'])); ?>
                                </div>
                            </div>
                            <div class="response-content">
                                <?php echo nl2br(htmlspecialchars($response['response_text'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <div class="response-form mt-4">
                    <h4 class="mb-3">إضافة رد</h4>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . '?id=' . $inquiry_id); ?>">
                        <div class="mb-3">
                            <label for="response_text" class="form-label">نص الرد</label>
                            <textarea class="form-control" id="response_text" name="response_text" rows="5" required></textarea>
                        </div>
                        
                        <?php if ($is_admin): ?>
                            <div class="mb-3">
                                <label class="form-label">تحديث الحالة</label>
                                <select class="form-select" name="status">
                                    <option value="">-- لا تغيير --</option>
                                    <option value="new" <?php echo $inquiry['status'] == 'new' ? 'selected' : ''; ?>>جديد</option>
                                    <option value="in_progress" <?php echo $inquiry['status'] == 'in_progress' ? 'selected' : ''; ?>>قيد المعالجة</option>
                                    <option value="resolved" <?php echo $inquiry['status'] == 'resolved' ? 'selected' : ''; ?>>تم الحل</option>
                                </select>
                            </div>
                        <?php endif; ?>
                        
                        <button type="submit" class="btn btn-primary">إرسال الرد</button>
                    </form>
                </div>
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
</body>
</html>
