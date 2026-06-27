<?php
// ملف إدارة الاستفسارات والشكاوى في لوحة التحكم

// تضمين ملف الإعدادات
require_once '../includes/config.php';

// التحقق مما إذا كان المستخدم مسجل الدخول ولديه صلاحيات المشرف
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// متغيرات لتخزين رسائل الخطأ والنجاح
$error = '';
$success = '';

// معالجة تغيير حالة الاستفسار
if (isset($_GET['change_status']) && !empty($_GET['change_status']) && isset($_GET['status']) && !empty($_GET['status'])) {
    $inquiry_id = intval($_GET['change_status']);
    $status = cleanInput($_GET['status']);
    
    // التحقق من صحة الحالة
    if (!in_array($status, ['new', 'in_progress', 'resolved'])) {
        $error = 'حالة غير صالحة';
    } else {
        try {
            $stmt = $conn->prepare("UPDATE inquiries SET status = :status, updated_at = NOW() WHERE inquiry_id = :inquiry_id");
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':inquiry_id', $inquiry_id);
            $stmt->execute();
            
            $success = 'تم تحديث حالة الاستفسار بنجاح';
        } catch(PDOException $e) {
            $error = 'حدث خطأ أثناء تحديث حالة الاستفسار: ' . $e->getMessage();
        }
    }
}

// معالجة حذف الاستفسار
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $inquiry_id = intval($_GET['delete']);
    
    try {
        // حذف المرفقات المرتبطة بالاستفسار
        $stmt = $conn->prepare("SELECT file_path FROM attachments WHERE inquiry_id = :inquiry_id");
        $stmt->bindParam(':inquiry_id', $inquiry_id);
        $stmt->execute();
        $attachments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($attachments as $attachment) {
            if (file_exists($attachment['file_path'])) {
                unlink($attachment['file_path']);
            }
        }
        
        // حذف المرفقات من قاعدة البيانات
        $stmt = $conn->prepare("DELETE FROM attachments WHERE inquiry_id = :inquiry_id");
        $stmt->bindParam(':inquiry_id', $inquiry_id);
        $stmt->execute();
        
        // حذف الردود المرتبطة بالاستفسار
        $stmt = $conn->prepare("DELETE FROM responses WHERE inquiry_id = :inquiry_id");
        $stmt->bindParam(':inquiry_id', $inquiry_id);
        $stmt->execute();
        
        // حذف الاستفسار
        $stmt = $conn->prepare("DELETE FROM inquiries WHERE inquiry_id = :inquiry_id");
        $stmt->bindParam(':inquiry_id', $inquiry_id);
        $stmt->execute();
        
        $success = 'تم حذف الاستفسار بنجاح';
    } catch(PDOException $e) {
        $error = 'حدث خطأ أثناء حذف الاستفسار: ' . $e->getMessage();
    }
}

// تحديد الفلتر الحالي
$status_filter = isset($_GET['status']) ? cleanInput($_GET['status']) : '';
$search_query = isset($_GET['search']) ? cleanInput($_GET['search']) : '';

// استعلام لاسترداد الاستفسارات
try {
    $query = "SELECT i.*, u.username, u.full_name 
              FROM inquiries i 
              JOIN users u ON i.user_id = u.user_id";
    
    $params = [];
    
    // إضافة فلتر الحالة إذا تم تحديده
    if (!empty($status_filter)) {
        $query .= " WHERE i.status = :status";
        $params[':status'] = $status_filter;
    }
    
    // إضافة فلتر البحث إذا تم تحديده
    if (!empty($search_query)) {
        if (empty($status_filter)) {
            $query .= " WHERE";
        } else {
            $query .= " AND";
        }
        $query .= " (i.title LIKE :search OR i.description LIKE :search OR u.username LIKE :search OR u.full_name LIKE :search)";
        $params[':search'] = '%' . $search_query . '%';
    }
    
    $query .= " ORDER BY i.created_at DESC";
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $inquiries = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = 'حدث خطأ أثناء استرداد الاستفسارات: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الاستفسارات - لوحة التحكم</title>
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
                        <a class="nav-link" href="users.php">إدارة المستخدمين</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="inquiries.php">إدارة الاستفسارات</a>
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
                    <h1>إدارة الاستفسارات</h1>
                </div>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <!-- فلترة وبحث -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <form method="GET" action="inquiries.php">
                                    <div class="input-group">
                                        <input type="text" name="search" class="form-control" placeholder="بحث في الاستفسارات..." value="<?php echo htmlspecialchars($search_query); ?>">
                                        <button class="btn btn-primary" type="submit">
                                            <i class="fas fa-search"></i> بحث
                                        </button>
                                    </div>
                                </form>
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-end">
                                    <a href="inquiries.php" class="btn btn-outline-secondary me-2">الكل</a>
                                    <a href="inquiries.php?status=new" class="btn <?php echo $status_filter == 'new' ? 'btn-info' : 'btn-outline-info'; ?> me-2">جديدة</a>
                                    <a href="inquiries.php?status=in_progress" class="btn <?php echo $status_filter == 'in_progress' ? 'btn-warning' : 'btn-outline-warning'; ?> me-2">قيد المعالجة</a>
                                    <a href="inquiries.php?status=resolved" class="btn <?php echo $status_filter == 'resolved' ? 'btn-success' : 'btn-outline-success'; ?>">تم الحل</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- قائمة الاستفسارات -->
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>العنوان</th>
                                        <th>المستخدم</th>
                                        <th>الحالة</th>
                                        <th>تاريخ الإنشاء</th>
                                        <th>آخر تحديث</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($inquiries)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center">لا توجد استفسارات</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($inquiries as $index => $inquiry): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo htmlspecialchars($inquiry['title']); ?></td>
                                                <td><?php echo htmlspecialchars($inquiry['full_name']); ?></td>
                                                <td>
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
                                                </td>
                                                <td><?php echo date('Y-m-d H:i', strtotime($inquiry['created_at'])); ?></td>
                                                <td><?php echo date('Y-m-d H:i', strtotime($inquiry['updated_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group">
                                                        <a href="../inquiry_details.php?id=<?php echo $inquiry['inquiry_id']; ?>" class="btn btn-sm btn-primary" title="عرض التفاصيل">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="تغيير الحالة">
                                                            <i class="fas fa-exchange-alt"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li>
                                                                <a class="dropdown-item" href="inquiries.php?change_status=<?php echo $inquiry['inquiry_id']; ?>&status=new">
                                                                    <span class="badge bg-info me-2">جديد</span> تعيين كجديد
                                                                </a>
                                                            </li>
                                                            <li>
                                                                <a class="dropdown-item" href="inquiries.php?change_status=<?php echo $inquiry['inquiry_id']; ?>&status=in_progress">
                                                                    <span class="badge bg-warning text-dark me-2">قيد المعالجة</span> تعيين قيد المعالجة
                                                                </a>
                                                            </li>
                                                            <li>
                                                                <a class="dropdown-item" href="inquiries.php?change_status=<?php echo $inquiry['inquiry_id']; ?>&status=resolved">
                                                                    <span class="badge bg-success me-2">تم الحل</span> تعيين كمحلول
                                                                </a>
                                                            </li>
                                                        </ul>
                                                        <a href="inquiries.php?delete=<?php echo $inquiry['inquiry_id']; ?>" class="btn btn-sm btn-danger btn-delete" title="حذف الاستفسار">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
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
