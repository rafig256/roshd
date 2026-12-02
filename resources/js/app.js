
import Quill from 'quill';
import 'quill/dist/quill.snow.css';

// راه‌اندازی عمومی ویرایشگر Quill
function initializeQuill(editorId, fieldId) {
    const editorElement = document.getElementById(editorId);

    // اگر ویرایشگر در این صفحه وجود ندارد، خارج شو
    if (!editorElement) return;

    const field = document.getElementById(fieldId);

    if (!field) return;

    const quill = new Quill(editorElement, {
        theme: 'snow',

        modules: {
            toolbar: [
                [{ header: [1, 2, 3, false] }],
                ['bold', 'italic', 'underline', 'strike'],
                [{ list: 'ordered' }, { list: 'bullet' }],
                [{ direction: 'rtl' }, { align: [] }],
                ['link'],
                ['clean'],
            ],
        },
    });

    // بارگذاری محتوای قبلی
    if (field.value) {
        quill.clipboard.dangerouslyPasteHTML(field.value);
    }

    // تنظیم پیش‌فرض راست‌چین برای متن فارسی
    quill.format('direction', 'rtl');
    quill.format('align', 'right');

    // انتقال محتوای ویرایشگر به فیلد مخفی هنگام ارسال فرم
    const form = editorElement.closest('form');

    if (form) {
        form.addEventListener('submit', function () {
            field.value = quill.getSemanticHTML();
        });
    }
}

// اجرای ویرایشگرها پس از بارگذاری صفحه
document.addEventListener('DOMContentLoaded', function () {
    // فرم ایجاد و ویرایش خبر
    initializeQuill('body-editor', 'body');

    // فرم ایجاد و ویرایش رویداد
    initializeQuill('description-editor', 'description');
});
