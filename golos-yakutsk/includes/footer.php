
</main>

<footer class="footer">
    <div class="container"
         data-ru="Учебный демонстрационный проект · «Голос горожанина — Якутск»"
         data-sah="Үөрэтэр көрдөрөр бырайыак · «Куорат олохтооҕун куолаһа — Дьокуускай»">
        Учебный демонстрационный проект · «Голос горожанина — Якутск»
    </div>
</footer>

<!-- ОСНОВНЫЕ ФУНКЦИИ САЙТА -->
<script src="assets/app.js?v=20261216"></script>

<!-- РЕЖИМ ДЛЯ СЛАБОВИДЯЩИХ -->
<script>
(function () {
    const button = document.getElementById('accessibility-toggle');

    if (!button) return;

    let enabled = localStorage.getItem('accessibilityMode') === 'on';

    function applyMode() {
        document.body.classList.toggle('accessibility-mode', enabled);
        button.classList.toggle('active', enabled);
        button.setAttribute('aria-pressed', String(enabled));

        button.setAttribute(
            'aria-label',
            enabled
                ? 'Выключить режим для слабовидящих'
                : 'Включить режим для слабовидящих'
        );

        button.title = enabled
            ? 'Обычная версия сайта'
            : 'Версия для слабовидящих';
    }

    applyMode();

    button.addEventListener('click', function () {
        enabled = !enabled;

        localStorage.setItem(
            'accessibilityMode',
            enabled ? 'on' : 'off'
        );

        applyMode();
    });
})();
</script>

<!-- ДЕМО-ВХОД ЧЕРЕЗ ГОСУСЛУГИ -->
<script>
(function () {
    const openButton = document.getElementById('esia-demo-open');
    const modal = document.getElementById('esia-demo-modal');
    const closeButton = document.getElementById('esia-demo-close');
    const cancelButton = document.getElementById('esia-demo-cancel');
    const confirmButton = document.getElementById('esia-demo-confirm');

    const profile = document.getElementById('esia-demo-profile');
    const profileName = document.getElementById('esia-demo-profile-name');
    const exitButton = document.getElementById('esia-demo-exit');

    if (!openButton || !modal || !profile) return;

    const loginBlock = openButton.closest('.esia-login');

    function openModal() {
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    function exitDemo() {
        profile.hidden = true;

        if (loginBlock) {
            loginBlock.hidden = false;
        }
    }

    openButton.addEventListener('click', openModal);

    if (closeButton) {
        closeButton.addEventListener('click', closeModal);
    }

    if (cancelButton) {
        cancelButton.addEventListener('click', closeModal);
    }

    if (exitButton) {
        exitButton.addEventListener('click', exitDemo);
    }

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (
            event.key === 'Escape' &&
            modal.classList.contains('is-open')
        ) {
            closeModal();
        }
    });

    if (confirmButton) {
        confirmButton.addEventListener('click', function () {
            const nameInput = document.getElementById('esia-demo-name');
            const phoneInput = document.getElementById('esia-demo-phone');

            const name = nameInput ? nameInput.value.trim() : '';
            const phone = phoneInput ? phoneInput.value.trim() : '';

            if (!name || !phone) {
                alert('Заполните демонстрационные данные.');
                return;
            }

            if (profileName) {
                profileName.textContent = name;
            }

            profile.hidden = false;

            if (loginBlock) {
                loginBlock.hidden = true;
            }

            closeModal();
        });
    }
})();
</script>

<!-- КНОПКА В НАЧАЛО ТЕКУЩЕЙ СТРАНИЦЫ -->
<a href="#top"
   class="back-to-top"
   id="back-to-top"
   aria-label="Вернуться в начало"
   data-ru-label="Вернуться в начало"
   data-sah-label="Саҕаланыытыгар">
    <img src="assets/up-arrow.png" alt="">
    <span data-ru="В начало" data-sah="Саҕаланыытыгар">В начало</span>
</a>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const button = document.getElementById('back-to-top');

    if (!button) return;

    function updateButton() {
        button.classList.toggle('visible', window.scrollY > 300);
    }

    window.addEventListener('scroll', updateButton, {
        passive: true
    });

    updateButton();

    button.addEventListener('click', function (event) {
        event.preventDefault();

        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
});
</script>

</body>
</html>
