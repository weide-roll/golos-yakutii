
document.addEventListener('DOMContentLoaded', function () {

    // =====================================
    // ПЕРЕКЛЮЧЕНИЕ РУССКОГО И ЯКУТСКОГО ЯЗЫКОВ
    // =====================================

    const languageButton = document.getElementById('language-toggle');
    const languageLabel = document.getElementById('language-label');

    function applyLanguage(language) {
        const selectedLanguage = language === 'sah' ? 'sah' : 'ru';
                // Переводим подписи кнопок и подсказки
        document.querySelectorAll('[data-ru-label][data-sah-label]').forEach(function (element) {
            element.setAttribute(
                'aria-label',
                element.getAttribute(
                    selectedLanguage === 'sah' ? 'data-sah-label' : 'data-ru-label'
                )
            );
        });

        document.querySelectorAll('[data-ru-title][data-sah-title]').forEach(function (element) {
            element.setAttribute(
                'title',
                element.getAttribute(
                    selectedLanguage === 'sah' ? 'data-sah-title' : 'data-ru-title'
                )
            );
        });
                // Переводим подсказки внутри полей ввода
        document.querySelectorAll('[data-ru-placeholder][data-sah-placeholder]').forEach(function (element) {
            element.placeholder = element.getAttribute(
                selectedLanguage === 'sah' ? 'data-sah-placeholder' : 'data-ru-placeholder'
            );
        });

        document.querySelectorAll('[data-ru][data-sah]').forEach(function (element) {
            element.textContent = element.getAttribute(
                selectedLanguage === 'sah' ? 'data-sah' : 'data-ru'
            );
        });

        document.documentElement.lang = selectedLanguage;
        // Перевод заголовка вкладки браузера
const pageTitle = document.getElementById('page-title');

if (pageTitle) {
    const russianTitle = pageTitle.getAttribute('data-ru');

    const yakutTitle =
        russianTitle === 'Редактирование инициативы'
            ? 'Көҕүлээһин көннөрүүтэ'
            : russianTitle;

    pageTitle.textContent =
        selectedLanguage === 'sah'
            ? yakutTitle
            : russianTitle;
}

        if (languageLabel) {
            languageLabel.textContent =
                selectedLanguage === 'sah' ? 'РУССКИЙ' : 'САХА';
        }

        if (languageButton) {
    const languageButtonText =
        selectedLanguage === 'sah' ? 'Тыл уларытыы' : 'Переключить язык';

    languageButton.setAttribute('aria-label', languageButtonText);
    languageButton.setAttribute('title', languageButtonText);
}

        localStorage.setItem('siteLanguage', selectedLanguage);
    }

    // При первом посещении используем русский язык
    const savedLanguage = localStorage.getItem('siteLanguage') || 'ru';
    applyLanguage(savedLanguage);

// Переключение языка — поддержка телефонов и компьютеров
// Переключение языка на телефонах и компьютерах
if (languageButton) {
    languageButton.addEventListener('click', function (event) {
        event.preventDefault();

        const currentLanguage =
            localStorage.getItem('siteLanguage') || 'ru';

        const newLanguage =
            currentLanguage === 'ru' ? 'sah' : 'ru';

        applyLanguage(newLanguage);
    });
}

    // =====================================
    // ПРОВЕРКА ФОРМ
    // =====================================

    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                form.reportValidity();
            }
        });
    });

    // =====================================
    // ПРОВЕРКА ГОЛОСОВАНИЯ
    // =====================================

    document.querySelectorAll('.vote-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.querySelector('input[name="option_id"]:checked')) {
                event.preventDefault();
                alert('Пожалуйста, выберите вариант ответа.');
            }
        });
    });

    // =====================================
    // АВТОМАТИЧЕСКАЯ СМЕНА ФОТОГРАФИЙ
    // =====================================

    const slides = document.querySelectorAll('.hero-slider img');

    if (slides.length > 1) {

        let currentSlide = 0;

        slides.forEach(function (slide, index) {
            slide.classList.toggle('active', index === 0);
        });

        setInterval(function () {

            slides[currentSlide].classList.remove('active');

            currentSlide++;

            if (currentSlide >= slides.length) {
                currentSlide = 0;
            }

            slides[currentSlide].classList.add('active');

        }, 4000);
    }

});
