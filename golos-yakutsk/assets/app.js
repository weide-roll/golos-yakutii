
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', event => {
      if (!form.checkValidity()) {
        event.preventDefault();
        form.reportValidity();
      }
    });
  });

  document.querySelectorAll('.vote-form').forEach(form => {
    form.addEventListener('submit', event => {
      if (!form.querySelector('input[name="option_id"]:checked')) {
        event.preventDefault();
        alert('Пожалуйста, выберите вариант ответа.');
      }
    });
  });

  // Плавная смена фотографий в главном баннере
  const slides = document.querySelectorAll('.hero-slider img');

  if (slides.length > 1) {
    let currentSlide = 0;

    setInterval(() => {
      slides[currentSlide].classList.remove('active');
      currentSlide = (currentSlide + 1) % slides.length;
      slides[currentSlide].classList.add('active');
    }, 5000);
  }
});
