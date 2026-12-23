// Ask before publishing (published versions are permanent)
document.querySelectorAll('[data-confirm]').forEach(function (button) {
  button.addEventListener('click', function (event) {
    if (!confirm(button.dataset.confirm)) event.preventDefault();
  });
});
// Enable "Acknowledge" only after the student ticks the box
var box = document.getElementById('readCheck');
var ackButton = document.getElementById('ackButton');
if (box && ackButton) {
  ackButton.disabled = !box.checked;
  box.addEventListener('change', function () { ackButton.disabled = !box.checked; });
}
