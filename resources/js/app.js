import Quill from 'quill';
import 'quill/dist/quill.snow.css';

document.addEventListener('DOMContentLoaded', function () {
    const editorElement = document.getElementById('body-editor');

    // فقط در صفحاتی که ویرایشگر وجود دارد اجرا شود
    if (!editorElement) return;

    const bodyField = document.getElementById('body');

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

    // محتوای قبلی (مثلاً در صورت خطای اعتبارسنجی)
    if (bodyField.value) {
        quill.clipboard.dangerouslyPasteHTML(bodyField.value);
    }

    // تنظیم پیش‌فرض راست‌چین برای متن فارسی
    quill.format('direction', 'rtl');
    quill.format('align', 'right');

    // انتقال محتوای ویرایشگر به فیلد body هنگام ارسال فرم
    const form = editorElement.closest('form');

    form.addEventListener('submit', function () {
        bodyField.value = quill.getSemanticHTML();
    });
});
