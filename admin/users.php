<?php
// ملف إدارة المستخدمين في لوحة التحكم

// تضمين ملف الإعدادات
require_once '../includes/config.php';

// التحقق مما إذا كان المستخدم مسجل الدخول ولديه صلاحيات المشرف
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// متغيرات لتخزين رسائل الخطأ والنجاح
$error = '';
$success = '';

// معالجة حذف المستخدم
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $user_id = intval($_GET['delete']);
    
    try {
        // التحقق من أن المستخدم ليس المشرف الحالي
        if ($user_id == $_SESSION['user_id']) {
            $error = 'لا يمكنك حذف حسابك الخاص';
        } else {
            $stmt = $conn->prepare("DELETE FROM users WHERE user_id = :user_id");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            $success = 'تم حذف المستخدم بنجاح';
        }
    } catch(PDOException $e) {
        $error = 'حدث خطأ أثناء حذف المستخدم: ' . $e->getMessage();
    }
}

// معالجة تغيير حالة المستخدم (حظر/تنشيط)
if (isset($_GET['toggle_status']) && !empty($_GET['toggle_status'])) {
    $user_id = intval($_GET['toggle_status']);
    
    try {
        // التحقق من أن المستخدم ليس المشرف الحالي
        if ($user_id == $_SESSION['user_id']) {
            $error = 'لا يمكنك تغيير حالة حسابك الخاص';
        } else {
            // استرجاع حالة المستخدم الحالية
            $stmt = $conn->prepare("SELECT status FROM users WHERE user_id = :user_id");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // تبديل الحالة
            $new_status = ($user['status'] == 'active') ? 'blocked' : 'active';
            
            $stmt = $conn->prepare("UPDATE users SET status = :status WHERE user_id = :user_id");
            $stmt->bindParam(':status', $new_status);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            $status_text = ($new_status == 'active') ? 'تنشيط' : 'حظر';
            $success = 'تم ' . $status_text . ' المستخدم بنجاح';
        }
    } catch(PDOException $e) {
        $error = 'حدث خطأ أثناء تغيير حالة المستخدم: ' . $e->getMessage();
    }
}

// استعلام لاسترداد جميع المستخدمين
try {
    $stmt = $conn->prepare("SELECT * FROM users ORDER BY created_at DESC");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = 'حدث خطأ أثناء استرداد المستخدمين: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين - لوحة التحكم</title>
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
                        <a class="nav-link" href="index.php">لوحة التحكم</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="users.php">إدارة المستخدمين</a>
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1>إدارة المستخدمين</h1>
                </div>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>اسم المستخدم</th>
                                        <th>البريد الإلكتروني</th>
                                        <th>الاسم الكامل</th>
                                        <th>نوع الحساب</th>
                                        <th>الحالة</th>
                                        <th>تاريخ التسجيل</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($users)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center">لا يوجد مستخدمون</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($users as $index => $user): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                                <td>
                                                    <?php if ($user['user_type'] == 'admin'): ?>
                                                        <span class="badge bg-primary">مشرف</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">مستخدم</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($user['status'] == 'active'): ?>
                                                        <span class="badge bg-success">نشط</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">محظور</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('Y-m-d H:i', strtotime($user['created_at'])); ?></td>
                                                <td>
                                                    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                                        <?php if ($user['status'] == 'active'): ?>
                                                            <a href="users.php?toggle_status=<?php echo $user['user_id']; ?>" class="btn btn-sm btn-warning" title="حظر المستخدم">
                                                                <i class="fas fa-ban"></i>
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="users.php?toggle_status=<?php echo $user['user_id']; ?>" class="btn btn-sm btn-success" title="تنشيط المستخدم">
                                                                <i class="fas fa-check"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                        <a href="users.php?delete=<?php echo $user['user_id']; ?>" class="btn btn-sm btn-danger btn-delete" title="حذف المستخدم">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted">لا يمكن تعديل</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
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
