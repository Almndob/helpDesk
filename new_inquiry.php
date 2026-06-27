<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام دعم العملاء - استفسار جديد</title>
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
                            <a class="nav-link active" href="new_inquiry.php">استفسار جديد</a>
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
        
        // الحصول على معرف المستخدم من الجلسة
        $user_id = $_SESSION['user_id'];
        
        // متغيرات لتخزين رسائل الخطأ والنجاح
        $error = '';
        $success = '';
        
        // التحقق مما إذا تم إرسال نموذج الاستفسار
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // الحصول على بيانات النموذج وتنظيفها
            $title = cleanInput($_POST['title']);
            $description = cleanInput($_POST['description']);
            
            // التحقق من صحة البيانات
            if (empty($title)) {
                $error = 'يرجى إدخال عنوان الاستفسار';
            } elseif (empty($description)) {
                $error = 'يرجى إدخال وصف الاستفسار';
            } else {
                try {
                    // بدء المعاملة
                    $conn->beginTransaction();
                    
                    // إدراج الاستفسار الجديد في قاعدة البيانات
                    $stmt = $conn->prepare("INSERT INTO inquiries (user_id, title, description) 
                                            VALUES (:user_id, :title, :description)");
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->bindParam(':title', $title);
                    $stmt->bindParam(':description', $description);
                    $stmt->execute();
                    
                    // الحصول على معرف الاستفسار المدرج حديثًا
                    $inquiry_id = $conn->lastInsertId();
                    
                    // معالجة المرفقات إذا تم تحميلها
                    if (isset($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
                        // إنشاء مجلد المرفقات إذا لم يكن موجودًا
                        $upload_dir = 'uploads/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        // الحد الأقصى لحجم الملف (5 ميجابايت)
                        $max_file_size = 5 * 1024 * 1024;
                        
                        // أنواع الملفات المسموح بها
                        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'text/plain'];
                        
                        // معالجة كل ملف مرفق
                        foreach ($_FILES['attachments']['name'] as $key => $name) {
                            if ($_FILES['attachments']['error'][$key] == 0) {
                                $file_tmp = $_FILES['attachments']['tmp_name'][$key];
                                $file_size = $_FILES['attachments']['size'][$key];
                                $file_type = $_FILES['attachments']['type'][$key];
                                
                                // التحقق من حجم الملف ونوعه
                                if ($file_size > $max_file_size) {
                                    $error = 'حجم الملف ' . $name . ' أكبر من الحد المسموح به (5 ميجابايت)';
                                    $conn->rollBack();
                                    break;
                                }
                                
                                if (!in_array($file_type, $allowed_types)) {
                                    $error = 'نوع الملف ' . $name . ' غير مسموح به';
                                    $conn->rollBack();
                                    break;
                                }
                                
                                // إنشاء اسم ملف فريد
                                $file_name = time() . '_' . $name;
                                $file_path = $upload_dir . $file_name;
                                
                                // نقل الملف إلى مجلد المرفقات
                                if (move_uploaded_file($file_tmp, $file_path)) {
                                    // إدراج معلومات المرفق في قاعدة البيانات
                                    $stmt = $conn->prepare("INSERT INTO attachments (inquiry_id, file_name, file_path, file_type, file_size) 
                                                            VALUES (:inquiry_id, :file_name, :file_path, :file_type, :file_size)");
                                    $stmt->bindParam(':inquiry_id', $inquiry_id);
                                    $stmt->bindParam(':file_name', $name);
                                    $stmt->bindParam(':file_path', $file_path);
                                    $stmt->bindParam(':file_type', $file_type);
                                    $stmt->bindParam(':file_size', $file_size);
                                    $stmt->execute();
                                } else {
                                    $error = 'فشل في تحميل الملف ' . $name;
                                    $conn->rollBack();
                                    break;
                                }
                            }
                        }
                    }
                    
                    // إذا لم تكن هناك أخطاء، قم بتأكيد المعاملة
                    if (empty($error)) {
                        $conn->commit();
                        $success = 'تم إنشاء الاستفسار بنجاح. <a href="inquiry_details.php?id=' . $inquiry_id . '">عرض التفاصيل</a>';
                        
                        // إعادة تعيين متغيرات النموذج
                        $title = '';
                        $description = '';
                    }
                } catch(PDOException $e) {
                    $conn->rollBack();
                    $error = 'حدث خطأ أثناء إنشاء الاستفسار: ' . $e->getMessage();
                }
            }
        }
        ?>
        
        <div class="row">
            <div class="col-md-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">الرئيسية</a></li>
                        <li class="breadcrumb-item"><a href="inquiries.php">استفساراتي</a></li>
                        <li class="breadcrumb-item active" aria-current="page">استفسار جديد</li>
                    </ol>
                </nav>
                
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">إنشاء استفسار جديد</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php else: ?>
                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label for="title" class="form-label">عنوان الاستفسار</label>
                                    <input type="text" class="form-control" id="title" name="title" value="<?php echo isset($title) ? htmlspecialchars($title) : ''; ?>" required>
                                    <small class="form-text text-muted">أدخل عنوانًا موجزًا وواضحًا للاستفسار</small>
                                </div>
                                <div class="mb-3">
                                    <label for="description" class="form-label">وصف الاستفسار</label>
                                    <textarea class="form-control" id="description" name="description" rows="6" required><?php echo isset($description) ? htmlspecialchars($description) : ''; ?></textarea>
                                    <small class="form-text text-muted">قدم وصفًا تفصيليًا للمشكلة أو الاستفسار</small>
                                </div>
                                <div class="mb-3">
                                    <label for="attachments" class="form-label">المرفقات (اختياري)</label>
                                    <input type="file" class="form-control" id="attachments" name="attachments[]" multiple>
                                    <small class="form-text text-muted">يمكنك تحميل ملفات متعددة (الحد الأقصى: 5 ميجابايت لكل ملف)</small>
                                    <small class="form-text d-block">الأنواع المسموح بها: JPEG, PNG, GIF, PDF, DOC, DOCX, TXT</small>
                                </div>
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <button type="submit" class="btn btn-primary">إرسال الاستفسار</button>
                                    <a href="inquiries.php" class="btn btn-outline-secondary">إلغاء</a>
                                </div>
                            </form>
                        <?php endif; ?>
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
