<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام دعم العملاء - الصفحة الرئيسية</title>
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
                        <a class="nav-link active" aria-current="page" href="index.php">الرئيسية</a>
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
        <div class="row">
            <div class="col-md-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h1 class="card-title">مرحباً بك في نظام دعم العملاء</h1>
                        <p class="card-text">
                            نظام دعم العملاء هو منصة متكاملة تتيح للعملاء تقديم استفساراتهم وشكاواهم ومتابعة معالجتها بسهولة.
                            يمكنك التواصل مع فريق الدعم الفني عبر نظام التذاكر أو الدردشة المباشرة للحصول على المساعدة.
                        </p>
                        <?php if (!isset($_SESSION['user_id'])): ?>
                            <div class="d-grid gap-2 d-md-flex justify-content-md-start">
                                <a href="register.php" class="btn btn-primary me-md-2">إنشاء حساب جديد</a>
                                <a href="login.php" class="btn btn-outline-primary">تسجيل الدخول</a>
                            </div>
                        <?php else: ?>
                            <div class="d-grid gap-2 d-md-flex justify-content-md-start">
                                <a href="new_inquiry.php" class="btn btn-primary me-md-2">إنشاء استفسار جديد</a>
                                <a href="inquiries.php" class="btn btn-outline-primary">عرض استفساراتي</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="card-title">كيف يمكننا مساعدتك؟</h2>
                        <div class="row mt-4">
                            <div class="col-md-6 mb-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-ticket-alt fa-2x text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5>نظام التذاكر</h5>
                                        <p>قم بإنشاء تذكرة جديدة لطلب المساعدة وتتبع حالة طلبك بسهولة.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-comments fa-2x text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5>الدردشة المباشرة</h5>
                                        <p>تواصل مباشرة مع فريق الدعم الفني للحصول على مساعدة فورية.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-question-circle fa-2x text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5>الأسئلة الشائعة</h5>
                                        <p>استعرض قائمة الأسئلة الشائعة للعثور على إجابات سريعة لاستفساراتك.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-user-shield fa-2x text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5>حساب شخصي</h5>
                                        <p>قم بإنشاء حساب شخصي لإدارة استفساراتك وتتبع حالتها.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <!-- الأسئلة الشائعة -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">الأسئلة الشائعة</h5>
                    </div>
                    <div class="card-body">
                        <div class="accordion" id="faqAccordion">
                            <?php
                            // هنا سيتم استدعاء الأسئلة الشائعة من قاعدة البيانات
                            // هذا مجرد مثال
                            $faqs = [
                                ['question' => 'كيف يمكنني إنشاء حساب جديد؟', 'answer' => 'يمكنك إنشاء حساب جديد من خلال النقر على زر "إنشاء حساب" في الصفحة الرئيسية وملء النموذج المطلوب.'],
                                ['question' => 'كيف يمكنني تقديم استفسار جديد؟', 'answer' => 'بعد تسجيل الدخول، انقر على "استفسار جديد" في القائمة العلوية وقم بملء النموذج المطلوب.'],
                                ['question' => 'كم من الوقت يستغرق الرد على الاستفسارات؟', 'answer' => 'نحن نسعى للرد على جميع الاستفسارات في غضون 24 ساعة عمل.']
                            ];

                            foreach ($faqs as $index => $faq):
                            ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="heading<?php echo $index; ?>">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $index; ?>" aria-expanded="false" aria-controls="collapse<?php echo $index; ?>">
                                        <?php echo htmlspecialchars($faq['question']); ?>
                                    </button>
                                </h2>
                                <div id="collapse<?php echo $index; ?>" class="accordion-collapse collapse" aria-labelledby="heading<?php echo $index; ?>" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        <?php echo htmlspecialchars($faq['answer']); ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-3">
                            <a href="faq.php" class="btn btn-outline-primary w-100">عرض جميع الأسئلة الشائعة</a>
                        </div>
                    </div>
                </div>

                <!-- معلومات الاتصال -->
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">معلومات الاتصال</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="fas fa-envelope text-primary me-2"></i> البريد الإلكتروني: support@example.com
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-phone text-primary me-2"></i> الهاتف: +123456789
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-clock text-primary me-2"></i> ساعات العمل: 9 صباحاً - 5 مساءً
                            </li>
                        </ul>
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
