<?php
// ملف لوحة التحكم الرئيسية للمشرف

// تضمين ملف الإعدادات
require_once '../includes/config.php';

// التحقق مما إذا كان المستخدم مسجل الدخول ولديه صلاحيات المشرف
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// استعلامات لاسترداد إحصائيات النظام
try {
    // إجمالي عدد المستخدمين
    $stmt = $conn->prepare("SELECT COUNT(*) as total_users FROM users");
    $stmt->execute();
    $total_users = $stmt->fetch(PDO::FETCH_ASSOC)['total_users'];
    
    // إجمالي عدد الاستفسارات
    $stmt = $conn->prepare("SELECT COUNT(*) as total_inquiries FROM inquiries");
    $stmt->execute();
    $total_inquiries = $stmt->fetch(PDO::FETCH_ASSOC)['total_inquiries'];
    
    // عدد الاستفسارات الجديدة
    $stmt = $conn->prepare("SELECT COUNT(*) as new_inquiries FROM inquiries WHERE status = 'new'");
    $stmt->execute();
    $new_inquiries = $stmt->fetch(PDO::FETCH_ASSOC)['new_inquiries'];
    
    // عدد الاستفسارات قيد المعالجة
    $stmt = $conn->prepare("SELECT COUNT(*) as in_progress_inquiries FROM inquiries WHERE status = 'in_progress'");
    $stmt->execute();
    $in_progress_inquiries = $stmt->fetch(PDO::FETCH_ASSOC)['in_progress_inquiries'];
    
    // عدد الاستفسارات المحلولة
    $stmt = $conn->prepare("SELECT COUNT(*) as resolved_inquiries FROM inquiries WHERE status = 'resolved'");
    $stmt->execute();
    $resolved_inquiries = $stmt->fetch(PDO::FETCH_ASSOC)['resolved_inquiries'];
    
    // أحدث الاستفسارات
    $stmt = $conn->prepare("SELECT i.*, u.username, u.full_name 
                            FROM inquiries i 
                            JOIN users u ON i.user_id = u.user_id 
                            ORDER BY i.created_at DESC 
                            LIMIT 5");
    $stmt->execute();
    $latest_inquiries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // أحدث المستخدمين
    $stmt = $conn->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
    $stmt->execute();
    $latest_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // عدد جلسات الدردشة النشطة
    $stmt = $conn->prepare("SELECT COUNT(*) as active_chat_sessions FROM chat_sessions WHERE status = 'active'");
    $stmt->execute();
    $active_chat_sessions = $stmt->fetch(PDO::FETCH_ASSOC)['active_chat_sessions'];
} catch(PDOException $e) {
    $error = 'حدث خطأ أثناء استرداد إحصائيات النظام: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - نظام دعم العملاء</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <!-- شريط التنقل -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="../index.php">نظام دعم العملاء</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">الرئيسية</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">لوحة التحكم</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">إدارة المستخدمين</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="inquiries.php">إدارة الاستفسارات</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="faq.php">إدارة الأسئلة الشائعة</a>
                    </li>
                </ul>
                <div class="d-flex">
                    <span class="navbar-text mx-3">
                        مرحباً، <?php echo htmlspecialchars($_SESSION['username']); ?>
                    </span>
                    <a href="../logout.php" class="btn btn-outline-light">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-12">
                <h1 class="mb-4">لوحة التحكم</h1>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- إحصائيات النظام -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card bg-primary text-white h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">إجمالي المستخدمين</h6>
                                        <h2 class="mb-0"><?php echo $total_users; ?></h2>
                                    </div>
                                    <i class="fas fa-users fa-3x opacity-50"></i>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a href="users.php" class="text-white text-decoration-none">عرض التفاصيل</a>
                                <i class="fas fa-arrow-circle-left text-white"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card bg-success text-white h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">إجمالي الاستفسارات</h6>
                                        <h2 class="mb-0"><?php echo $total_inquiries; ?></h2>
                                    </div>
                                    <i class="fas fa-ticket-alt fa-3x opacity-50"></i>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a href="inquiries.php" class="text-white text-decoration-none">عرض التفاصيل</a>
                                <i class="fas fa-arrow-circle-left text-white"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card bg-warning text-dark h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">استفسارات جديدة</h6>
                                        <h2 class="mb-0"><?php echo $new_inquiries; ?></h2>
                                    </div>
                                    <i class="fas fa-bell fa-3x opacity-50"></i>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a href="inquiries.php?status=new" class="text-dark text-decoration-none">عرض التفاصيل</a>
                                <i class="fas fa-arrow-circle-left text-dark"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card bg-info text-white h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">جلسات دردشة نشطة</h6>
                                        <h2 class="mb-0"><?php echo $active_chat_sessions; ?></h2>
                                    </div>
                                    <i class="fas fa-comments fa-3x opacity-50"></i>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a href="../live_chat.php" class="text-white text-decoration-none">عرض التفاصيل</a>
                                <i class="fas fa-arrow-circle-left text-white"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- إحصائيات حالة الاستفسارات -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0">حالة الاستفسارات</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4 text-center">
                                        <div class="py-3">
                                            <h5>جديدة</h5>
                                            <div class="display-4 fw-bold text-info"><?php echo $new_inquiries; ?></div>
                                            <div class="text-muted">
                                                <?php echo round(($new_inquiries / $total_inquiries) * 100, 1); ?>% من الإجمالي
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <div class="py-3">
                                            <h5>قيد المعالجة</h5>
                                            <div class="display-4 fw-bold text-warning"><?php echo $in_progress_inquiries; ?></div>
                                            <div class="text-muted">
                                                <?php echo round(($in_progress_inquiries / $total_inquiries) * 100, 1); ?>% من الإجمالي
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <div class="py-3">
                                            <h5>تم الحل</h5>
                                            <div class="display-4 fw-bold text-success"><?php echo $resolved_inquiries; ?></div>
                                            <div class="text-muted">
                                                <?php echo round(($resolved_inquiries / $total_inquiries) * 100, 1); ?>% من الإجمالي
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- أحدث الاستفسارات والمستخدمين -->
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">أحدث الاستفسارات</h5>
                                <a href="inquiries.php" class="btn btn-sm btn-primary">عرض الكل</a>
                            </div>
                            <div class="card-body">
                                <?php if (empty($latest_inquiries)): ?>
                                    <div class="text-center text-muted py-3">
                                        لا توجد استفسارات حتى الآن
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($latest_inquiries as $inquiry): ?>
                                            <a href="../inquiry_details.php?id=<?php echo $inquiry['inquiry_id']; ?>" class="list-group-item list-group-item-action">
                                                <div class="d-flex w-100 justify-content-between">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($inquiry['title']); ?></h6>
                                                    <small>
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
                                                        }
                                                        ?>
                                                    </small>
                                                </div>
                                                <p class="mb-1">
                                                    <small>
                                                        بواسطة: <?php echo htmlspecialchars($inquiry['full_name']); ?>
                                                    </small>
                                                </p>
                                                <small class="text-muted">
                                                    <?php echo date('Y-m-d H:i', strtotime($inquiry['created_at'])); ?>
                                                </small>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">أحدث المستخدمين</h5>
                                <a href="users.php" class="btn btn-sm btn-primary">عرض الكل</a>
                            </div>
                            <div class="card-body">
                                <?php if (empty($latest_users)): ?>
                                    <div class="text-center text-muted py-3">
                                        لا يوجد مستخدمون حتى الآن
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($latest_users as $user): ?>
                                            <div class="list-group-item">
                                                <div class="d-flex w-100 justify-content-between">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($user['full_name']); ?></h6>
                                                    <small>
                                                        <?php if ($user['user_type'] == 'admin'): ?>
                                                            <span class="badge bg-primary">مشرف</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">مستخدم</span>
                                                        <?php endif; ?>
                                                    </small>
                                                </div>
                                                <p class="mb-1">
                                                    <small>
                                                        <?php echo htmlspecialchars($user['email']); ?>
                                                    </small>
                                                </p>
                                                <small class="text-muted">
                                                    تاريخ التسجيل: <?php echo date('Y-m-d H:i', strtotime($user['created_at'])); ?>
                                                </small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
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
                        <li><a href="../index.php" class="text-white">الرئيسية</a></li>
                        <li><a href="index.php" class="text-white">لوحة التحكم</a></li>
                        <li><a href="../logout.php" class="text-white">تسجيل الخروج</a></li>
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
    <script src="../js/main.js"></script>
</body>
</html>
