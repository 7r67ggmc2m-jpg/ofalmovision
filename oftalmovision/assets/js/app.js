// Menú lateral en móvil
document.addEventListener('DOMContentLoaded', function () {
  var burger = document.getElementById('burger');
  var nav = document.getElementById('nav');
  var scrim = document.getElementById('scrim');
  if (!burger || !nav || !scrim) return;
  burger.addEventListener('click', function () {
    nav.classList.add('open');
    scrim.classList.add('show');
  });
  scrim.addEventListener('click', function () {
    nav.classList.remove('open');
    scrim.classList.remove('show');
  });
});
