<?php
// ملف إدارة الأسئلة الشائعة في لوحة التحكم

// تضمين ملف الإعدادات
require_once '../includes/config.php';

// التحقق مما إذا كان المستخدم مسجل الدخول ولديه صلاحيات المشرف
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// متغيرات لتخزين رسائل الخطأ والنجاح
$error = '';
$success = '';

// معالجة إضافة سؤال شائع جديد
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $question = cleanInput($_POST['question']);
    $answer = cleanInput($_POST['answer']);
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    if (empty($question)) {
        $error = 'يرجى إدخال السؤال';
    } elseif (empty($answer)) {
        $error = 'يرجى إدخال الإجابة';
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO faq (question, answer, is_featured) VALUES (:question, :answer, :is_featured)");
            $stmt->bindParam(':question', $question);
            $stmt->bindParam(':answer', $answer);
            $stmt->bindParam(':is_featured', $is_featured);
            $stmt->execute();
            
            $success = 'تمت إضافة السؤال الشائع بنجاح';
        } catch(PDOException $e) {
            $error = 'حدث خطأ أثناء إضافة السؤال الشائع: ' . $e->getMessage();
        }
    }
}

// معالجة تحديث سؤال شائع
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit') {
    $faq_id = intval($_POST['faq_id']);
    $question = cleanInput($_POST['question']);
    $answer = cleanInput($_POST['answer']);
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    if (empty($question)) {
        $error = 'يرجى إدخال السؤال';
    } elseif (empty($answer)) {
        $error = 'يرجى إدخال الإجابة';
    } else {
        try {
            $stmt = $conn->prepare("UPDATE faq SET question = :question, answer = :answer, is_featured = :is_featured WHERE faq_id = :faq_id");
            $stmt->bindParam(':question', $question);
            $stmt->bindParam(':answer', $answer);
            $stmt->bindParam(':is_featured', $is_featured);
            $stmt->bindParam(':faq_id', $faq_id);
            $stmt->execute();
            
            $success = 'تم تحديث السؤال الشائع بنجاح';
        } catch(PDOException $e) {
            $error = 'حدث خطأ أثناء تحديث السؤال الشائع: ' . $e->getMessage();
        }
    }
}

// معالجة حذف سؤال شائع
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $faq_id = intval($_GET['delete']);
    
    try {
        $stmt = $conn->prepare("DELETE FROM faq WHERE faq_id = :faq_id");
        $stmt->bindParam(':faq_id', $faq_id);
        $stmt->execute();
        
        $success = 'تم حذف السؤال الشائع بنجاح';
    } catch(PDOException $e) {
        $error = 'حدث خطأ أثناء حذف السؤال الشائع: ' . $e->getMessage();
    }
}

// معالجة تغيير حالة التمييز
if (isset($_GET['toggle_featured']) && !empty($_GET['toggle_featured'])) {
    $faq_id = intval($_GET['toggle_featured']);
    
    try {
        // استرجاع حالة التمييز الحالية
        $stmt = $conn->prepare("SELECT is_featured FROM faq WHERE faq_id = :faq_id");
        $stmt->bindParam(':faq_id', $faq_id);
        $stmt->execute();
        $faq = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // تبديل الحالة
        $new_featured = $faq['is_featured'] ? 0 : 1;
        
        $stmt = $conn->prepare("UPDATE faq SET is_featured = :is_featured WHERE faq_id = :faq_id");
        $stmt->bindParam(':is_featured', $new_featured);
        $stmt->bindParam(':faq_id', $faq_id);
        $stmt->execute();
        
        $status_text = $new_featured ? 'تمييز' : 'إلغاء تمييز';
        $success = 'تم ' . $status_text . ' السؤال الشائع بنجاح';
    } catch(PDOException $e) {
        $error = 'حدث خطأ أثناء تغيير حالة التمييز: ' . $e->getMessage();
    }
}

// استعلام لاسترداد الأسئلة الشائعة
try {
    $stmt = $conn->prepare("SELECT * FROM faq ORDER BY is_featured DESC, created_at DESC");
    $stmt->execute();
    $faqs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = 'حدث خطأ أثناء استرداد الأسئلة الشائعة: ' . $e->getMessage();
}

// استرجاع سؤال شائع للتعديل
$edit_faq = null;
if (isset($_GET['edit']) && !empty($_GET['edit'])) {
    $faq_id = intval($_GET['edit']);
    
    try {
        $stmt = $conn->prepare("SELECT * FROM faq WHERE faq_id = :faq_id");
        $stmt->bindParam(':faq_id', $faq_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $edit_faq = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } catch(PDOException $e) {
        $error = 'حدث خطأ أثناء استرداد السؤال الشائع للتعديل: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأسئلة الشائعة - لوحة التحكم</title>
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
                        <a class="nav-link" href="inquiries.php">إدارة الاستفسارات</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="faq.php">إدارة الأسئلة الشائعة</a>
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
                    <h1>إدارة الأسئلة الشائعة</h1>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFaqModal">
                        <i class="fas fa-plus-circle me-2"></i>إضافة سؤال جديد
                    </button>
                </div>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <!-- قائمة الأسئلة الشائعة -->
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>السؤال</th>
                                        <th>الإجابة</th>
                                        <th>مميز</th>
                                        <th>تاريخ الإنشاء</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($faqs)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center">لا توجد أسئلة شائعة</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($faqs as $index => $faq): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo htmlspecialchars($faq['question']); ?></td>
                                                <td><?php echo mb_substr(htmlspecialchars($faq['answer']), 0, 100) . (mb_strlen($faq['answer']) > 100 ? '...' : ''); ?></td>
                                                <td>
                                                    <?php if ($faq['is_featured']): ?>
                                                        <span class="badge bg-primary">مميز</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">غير مميز</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('Y-m-d H:i', strtotime($faq['created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group">
                                                        <a href="faq.php?edit=<?php echo $faq['faq_id']; ?>" class="btn btn-sm btn-primary" title="تعديل">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <?php if ($faq['is_featured']): ?>
                                                            <a href="faq.php?toggle_featured=<?php echo $faq['faq_id']; ?>" class="btn btn-sm btn-warning" title="إلغاء التمييز">
                                                                <i class="fas fa-star"></i>
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="faq.php?toggle_featured=<?php echo $faq['faq_id']; ?>" class="btn btn-sm btn-secondary" title="تمييز">
                                                                <i class="far fa-star"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                        <a href="faq.php?delete=<?php echo $faq['faq_id']; ?>" class="btn btn-sm btn-danger btn-delete" title="حذف">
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

    <!-- نافذة إضافة سؤال شائع جديد -->
    <div class="modal fade" id="addFaqModal" tabindex="-1" aria-labelledby="addFaqModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addFaqModalLabel">إضافة سؤال شائع جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="faq.php">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="question" class="form-label">السؤال</label>
                            <input type="text" class="form-control" id="question" name="question" required>
                        </div>
                        <div class="mb-3">
                            <label for="answer" class="form-label">الإجابة</label>
                            <textarea class="form-control" id="answer" name="answer" rows="5" required></textarea>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured">
                            <label class="form-check-label" for="is_featured">
                                سؤال مميز (يظهر في الصفحة الرئيسية)
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">إضافة</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- نافذة تعديل سؤال شائع -->
    <?php if ($edit_faq): ?>
        <div class="modal fade" id="editFaqModal" tabindex="-1" aria-labelledby="editFaqModalLabel" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editFaqModalLabel">تعديل سؤال شائع</h5>
                        <button type="button" class="btn-close" onclick="window.location.href='faq.php'" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="faq.php">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="faq_id" value="<?php echo $edit_faq['faq_id']; ?>">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="edit_question" class="form-label">السؤال</label>
                                <input type="text" class="form-control" id="edit_question" name="question" value="<?php echo htmlspecialchars($edit_faq['question']); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="edit_answer" class="form-label">الإجابة</label>
                                <textarea class="form-control" id="edit_answer" name="answer" rows="5" required><?php echo htmlspecialchars($edit_faq['answer']); ?></textarea>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="edit_is_featured" name="is_featured" <?php echo $edit_faq['is_featured'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="edit_is_featured">
                                    سؤال مميز (يظهر في الصفحة الرئيسية)
                                </label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <a href="faq.php" class="btn btn-secondary">إلغاء</a>
                            <button type="submit" class="btn btn-primary">حفظ التغييرات</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var editFaqModal = new bootstrap.Modal(document.getElementById('editFaqModal'));
                editFaqModal.show();
            });
        </script>
    <?php endif; ?>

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
