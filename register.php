<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام دعم العملاء - إنشاء حساب جديد</title>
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
                    <a href="login.php" class="btn btn-outline-light me-2">تسجيل الدخول</a>
                    <a href="register.php" class="btn btn-light active">إنشاء حساب</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <div class="container mt-5">
        <div class="auth-form">
            <h2 class="form-title">إنشاء حساب جديد</h2>
            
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
            
            // التحقق مما إذا تم إرسال نموذج التسجيل
            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                // الحصول على بيانات النموذج وتنظيفها
                $username = cleanInput($_POST['username']);
                $email = cleanInput($_POST['email']);
                $password = $_POST['password'];
                $confirm_password = $_POST['confirm_password'];
                $full_name = cleanInput($_POST['full_name']);
                $phone = cleanInput($_POST['phone']);
                $user_type = isset($_POST['user_type']) ? cleanInput($_POST['user_type']) : 'user';
                
                // التحقق من صحة البيانات
                if (empty($username)) {
                    $error = 'يرجى إدخال اسم المستخدم';
                } elseif (empty($email)) {
                    $error = 'يرجى إدخال البريد الإلكتروني';
                } elseif (empty($password)) {
                    $error = 'يرجى إدخال كلمة المرور';
                } elseif (empty($confirm_password)) {
                    $error = 'يرجى تأكيد كلمة المرور';
                } elseif ($password != $confirm_password) {
                    $error = 'كلمة المرور وتأكيد كلمة المرور غير متطابقين';
                } elseif (empty($full_name)) {
                    $error = 'يرجى إدخال الاسم الكامل';
                } elseif (strlen($password) < 6) {
                    $error = 'يجب أن تكون كلمة المرور على الأقل 6 أحرف';
                } else {
                    try {
                        // التحقق من وجود المستخدم في قاعدة البيانات
                        $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email OR username = :username");
                        $stmt->bindParam(':email', $email);
                        $stmt->bindParam(':username', $username);
                        $stmt->execute();
                        
                        if ($stmt->rowCount() > 0) {
                            $error = 'البريد الإلكتروني أو اسم المستخدم مسجل بالفعل';
                        } else {
                            // تشفير كلمة المرور
                            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                            
                            // إدراج المستخدم الجديد في قاعدة البيانات
                            $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone, user_type) VALUES (:username, :email, :password, :full_name, :phone, :user_type)");
                            $stmt->bindParam(':username', $username);
                            $stmt->bindParam(':email', $email);
                            $stmt->bindParam(':password', $hashed_password);
                            $stmt->bindParam(':full_name', $full_name);
                            $stmt->bindParam(':phone', $phone);
                            $stmt->bindParam(':user_type', $user_type);
                            $stmt->execute();
                            
                            $success = 'تم إنشاء الحساب بنجاح. يمكنك الآن <a href="login.php">تسجيل الدخول</a>';
                        }
                    } catch(PDOException $e) {
                        $error = 'حدث خطأ أثناء إنشاء الحساب: ' . $e->getMessage();
                    }
                }
            }
            ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php else: ?>
                <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                    <div class="mb-3">
                        <label for="username" class="form-label">اسم المستخدم</label>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">البريد الإلكتروني</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="full_name" class="form-label">الاسم الكامل</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">رقم الهاتف</label>
                        <input type="tel" class="form-control" id="phone" name="phone">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">كلمة المرور</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <small class="form-text text-muted">يجب أن تكون كلمة المرور على الأقل 6 أحرف</small>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">تأكيد كلمة المرور</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">نوع الحساب</label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="user_type" id="user_type_user" value="user" checked>
                            <label class="form-check-label" for="user_type_user">
                                مستخدم عادي
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="user_type" id="user_type_admin" value="admin">
                            <label class="form-check-label" for="user_type_admin">
                                مشرف
                            </label>
                        </div>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">إنشاء حساب</button>
                    </div>
                </form>
            <?php endif; ?>
            
            <div class="mt-3 text-center">
                <p>لديك حساب بالفعل؟ <a href="login.php">تسجيل الدخول</a></p>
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
