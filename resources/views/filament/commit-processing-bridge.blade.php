{{--
    Filament сам блокує кнопки дій (disabled + вбудований спінер) через
    Alpine-змінну `isProcessing`, яка вмикається подіями `form-processing-started`
    / `form-processing-finished` на найближчому <form> (див.
    vendor/filament/support/resources/views/components/button/index.blade.php).

    Але ці події диспатчить сам лише код завантаження файлів — для нового
    файлу (addfilestart/processfile), а НЕ для перестановки вже завантажених
    (reorderfiles): vendor/filament/forms/resources/js/components/file-upload.js.
    Через це драг фото в галереї запускає свій запит, кнопка «Зберегти»
    лишається клікабельною, і клік по ній під час реордеру шле другий
    Livewire-запит того самого компонента одночасно з першим — жоден не
    доходить до кінця.

    Навмисно НЕ на будь-який комміт компонента (як було в попередній версії
    цього файла) — лише на той самий виклик, який реально робить
    reorderfiles: `$wire.reorderFormUploadedFiles(statePath, files)`
    (file-upload.blade.php). Коміт несе список викликаних методів у
    `commit.calls` (vendor/livewire/livewire/dist/livewire.js, клас Commit,
    toRequestPayload()) — фільтруємо по імені методу.

    Чому не ловити взагалі будь-який комміт: на формі можуть бути інші
    фонові дії (автозбереження окремого поля, live-валідація тощо), і
    блокувати кнопку «Зберегти» під час КОЖНОЇ з них — вводить у оману
    («чому воно блокується, я просто друкую») без жодної користі, бо
    реальний ризик — тільки в цьому одному конкретному виклику.
--}}
<script>
    document.addEventListener('livewire:init', () => {
        Livewire.hook('commit', ({ component, commit, respond }) => {
            const isFileReorder = (commit.calls ?? []).some(
                (call) => call.method === 'reorderFormUploadedFiles',
            )

            if (! isFileReorder) {
                return
            }

            const forms = component.el.querySelectorAll('form')

            if (! forms.length) {
                return
            }

            // detail обов'язково непорожній: Alpine-обробник Filament читає
            // event.detail.message без перевірки на null (button/index.blade.php).
            forms.forEach((form) => form.dispatchEvent(new CustomEvent('form-processing-started', {
                composed: true,
                cancelable: true,
                detail: { message: null },
            })))

            respond(() => {
                forms.forEach((form) => form.dispatchEvent(new CustomEvent('form-processing-finished', {
                    composed: true,
                    cancelable: true,
                })))
            })
        })
    })

    // Справжній захист від втрати даних — не візуальна плашка (її легко не
    // помітити чи проскролити повз), а стандартний діалог браузера. Приклад
    // кейсу, який і змусив це додати: перетягнули фото в галереї — це лише
    // синхронізує порядок у стані поля, нічого не пише в БД, доки окремо не
    // натиснути «Зберегти» всю форму; без цього попередження користувач міг
    // піти зі сторінки одразу після драгу, вирішивши, що вже збереглося.
    //
    // [wire\:dirty] — ті самі елементи, якими вже позначені нагадування
    // «Є незбережені зміни» (form-status.blade.php, admin-save-bar.blade.php):
    // Livewire сам показує/ховає їх, тож перевірка їхньої видимості тут —
    // це перевірка actual dirty-стану форми, без дублювання логіки.
    window.addEventListener('beforeunload', (event) => {
        const hasUnsavedChanges = [...document.querySelectorAll('[wire\\:dirty]')]
            .some((el) => getComputedStyle(el).display !== 'none')

        if (! hasUnsavedChanges) {
            return
        }

        event.preventDefault()
        event.returnValue = ''
    })
</script>
