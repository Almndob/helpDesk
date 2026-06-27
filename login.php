<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام دعم العملاء - تسجيل الدخول</title>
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
                </ul>
                <div class="d-flex">
                    <a href="login.php" class="btn btn-outline-light me-2 active">تسجيل الدخول</a>
                    <a href="register.php" class="btn btn-light">إنشاء حساب</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <div class="container mt-5">
        <div class="auth-form">
            <h2 class="form-title">تسجيل الدخول</h2>
            
            <?php
            // تضمين ملف الإعدادات
            require_once 'includes/config.php';
            
            // التحقق مما إذا كان المستخدم مسجل الدخول بالفعل
            if (isLoggedIn()) {
                redirect('index.php');
            }
            
            // متغيرات لتخزين رسائل الخطأ والنجاح
            $error = '';
            $success = '';
            
            // التحقق مما إذا تم إرسال نموذج تسجيل الدخول
            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                // الحصول على بيانات النموذج وتنظيفها
                $email = cleanInput($_POST['email']);
                $password = $_POST['password'];
                
                // التحقق من صحة البيانات
                if (empty($email)) {
                    $error = 'يرجى إدخال البريد الإلكتروني';
                } elseif (empty($password)) {
                    $error = 'يرجى إدخال كلمة المرور';
                } else {
                    try {
                        // التحقق من وجود المستخدم في قاعدة البيانات
                        $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
                        $stmt->bindParam(':email', $email);
                        $stmt->execute();
                        
                        if ($stmt->rowCount() > 0) {
                            $user = $stmt->fetch(PDO::FETCH_ASSOC);
                            
                            // التحقق من كلمة المرور
                            if (password_verify($password, $user['password'])) {
                                // التحقق من حالة المستخدم
                                if ($user['status'] == 'blocked') {
                                    $error = 'تم حظر حسابك. يرجى التواصل مع الإدارة.';
                                } else {
                                    // تخزين بيانات المستخدم في الجلسة
                                    $_SESSION['user_id'] = $user['user_id'];
                                    $_SESSION['username'] = $user['username'];
                                    $_SESSION['email'] = $user['email'];
                                    $_SESSION['user_type'] = $user['user_type'];
                                    
                                    // إعادة التوجيه إلى الصفحة الرئيسية
                                    if ($user['user_type'] == 'admin') {
                                        redirect('admin/index.php');
                                    } else {
                                        redirect('index.php');
                                    }
                                }
                            } else {
                                $error = 'كلمة المرور غير صحيحة';
                            }
                        } else {
                            $error = 'البريد الإلكتروني غير مسجل';
                        }
                    } catch(PDOException $e) {
                        $error = 'حدث خطأ أثناء تسجيل الدخول: ' . $e->getMessage();
                    }
                }
            }
            ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                <div class="mb-3">
                    <label for="email" class="form-label">البريد الإلكتروني</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">كلمة المرور</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                    <label class="form-check-label" for="remember">تذكرني</label>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">تسجيل الدخول</button>
                </div>
            </form>
            
            <div class="mt-3 text-center">
                <p>ليس لديك حساب؟ <a href="register.php">إنشاء حساب جديد</a></p>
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
