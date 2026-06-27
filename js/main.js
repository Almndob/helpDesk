// ملف JavaScript الرئيسي لنظام دعم العملاء

document.addEventListener('DOMContentLoaded', function() {
    // تفعيل التلميحات (Tooltips)
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // تفعيل النوافذ المنبثقة (Popovers)
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // التحقق من صحة نماذج التسجيل وتسجيل الدخول
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    // وظيفة البحث في الأسئلة الشائعة
    const faqSearchForm = document.getElementById('faqSearchForm');
    if (faqSearchForm) {
        faqSearchForm.addEventListener('submit', function(e) {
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
    }

    // تمرير إلى أسفل منطقة الدردشة
    const chatMessages = document.getElementById('chatMessages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    // تحديث الدردشة كل 10 ثوانٍ
    if (document.querySelector('.chat-container')) {
        setInterval(function() {
            const sessionId = new URLSearchParams(window.location.search).get('session_id');
            if (sessionId) {
                fetch(`live_chat_update.php?session_id=${sessionId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.html) {
                            document.getElementById('chatMessages').innerHTML = data.html;
                            document.getElementById('chatMessages').scrollTop = document.getElementById('chatMessages').scrollHeight;
                        }
                    })
                    .catch(error => console.error('Error updating chat:', error));
            }
        }, 10000);
    }

    // معاينة الملفات المرفقة قبل الرفع
    const attachmentInput = document.getElementById('attachments');
    if (attachmentInput) {
        attachmentInput.addEventListener('change', function() {
            const fileList = document.getElementById('fileList');
            if (!fileList) return;
            
            fileList.innerHTML = '';
            
            if (this.files.length > 0) {
                const fileListContainer = document.createElement('div');
                fileListContainer.className = 'mt-2';
                
                for (let i = 0; i < this.files.length; i++) {
                    const file = this.files[i];
                    const fileItem = document.createElement('div');
                    fileItem.className = 'mb-1';
                    fileItem.innerHTML = `<i class="fas fa-file me-2"></i>${file.name} <small class="text-muted">(${(file.size / 1024).toFixed(2)} KB)</small>`;
                    fileListContainer.appendChild(fileItem);
                }
                
                fileList.appendChild(fileListContainer);
            }
        });
    }

    // تأكيد حذف العناصر
    const deleteButtons = document.querySelectorAll('.btn-delete');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('هل أنت متأكد من أنك تريد حذف هذا العنصر؟')) {
                e.preventDefault();
            }
        });
    });
});
