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
});
