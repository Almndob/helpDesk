<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام دعم العملاء - الأسئلة الشائعة</title>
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
                        <a class="nav-link active" href="faq.php">الأسئلة الشائعة</a>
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
        
        // استعلام لاسترداد الأسئلة الشائعة
        try {
            $stmt = $conn->prepare("SELECT * FROM faq ORDER BY is_featured DESC, created_at DESC");
            $stmt->execute();
            $faqs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            echo displayError('حدث خطأ أثناء استرداد الأسئلة الشائعة: ' . $e->getMessage());
        }
        ?>
        
        <div class="row">
            <div class="col-md-12">
                <h1 class="mb-4">الأسئلة الشائعة</h1>
                
                <!-- بحث في الأسئلة الشائعة -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <form id="faqSearchForm">
                            <div class="input-group">
                                <input type="text" id="faqSearch" class="form-control" placeholder="ابحث في الأسئلة الشائعة...">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i> بحث
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- قائمة الأسئلة الشائعة -->
                <div class="card shadow-sm">
                    <div class="card-body">
                        <?php if (empty($faqs)): ?>
                            <div class="alert alert-info">
                                لا توجد أسئلة شائعة متاحة حاليًا.
                            </div>
                        <?php else: ?>
                            <div class="accordion" id="faqAccordion">
                                <?php foreach ($faqs as $index => $faq): ?>
                                    <div class="accordion-item faq-item">
                                        <h2 class="accordion-header" id="heading<?php echo $index; ?>">
                                            <button class="accordion-button <?php echo $index > 0 ? 'collapsed' : ''; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $index; ?>" aria-expanded="<?php echo $index === 0 ? 'true' : 'false'; ?>" aria-controls="collapse<?php echo $index; ?>">
                                                <?php echo htmlspecialchars($faq['question']); ?>
                                                <?php if ($faq['is_featured']): ?>
                                                    <span class="badge bg-primary ms-2">مميز</span>
                                                <?php endif; ?>
                                            </button>
                                        </h2>
                                        <div id="collapse<?php echo $index; ?>" class="accordion-collapse collapse <?php echo $index === 0 ? 'show' : ''; ?>" aria-labelledby="heading<?php echo $index; ?>" data-bs-parent="#faqAccordion">
                                            <div class="accordion-body">
                                                <?php echo nl2br(htmlspecialchars($faq['answer'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- لم تجد إجابة لسؤالك؟ -->
                <div class="card shadow-sm mt-4">
                    <div class="card-body text-center">
                        <h5>لم تجد إجابة لسؤالك؟</h5>
                        <p>يمكنك إرسال استفسار جديد وسيقوم فريق الدعم الفني بالرد عليك في أقرب وقت ممكن.</p>
                        <?php if (isLoggedIn()): ?>
                            <a href="new_inquiry.php" class="btn btn-primary">
                                <i class="fas fa-plus-circle me-2"></i>إرسال استفسار جديد
                            </a>
                        <?php else: ?>
                            <div>
                                <a href="login.php" class="btn btn-primary me-2">تسجيل الدخول</a>
                                <a href="register.php" class="btn btn-outline-primary">إنشاء حساب جديد</a>
                            </div>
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
    <script>
        // بحث في الأسئلة الشائعة
        document.getElementById('faqSearchForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const searchTerm = document.getElementById('faqSearch').value.toLowerCase();
            const faqItems = document.querySelectorAll('.faq-item');
            
            faqItems.forEach(function(item) {
                const question = item.querySelector('.accordion-button').textContent.toLowerCase();
                const answer = item.querySelector('.accordion-body').textContent.toLowerCase();
                
                if (question.includes(searchTerm) || answer.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>
