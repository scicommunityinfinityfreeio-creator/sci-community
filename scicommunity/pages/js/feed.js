// Design prototype interactions (Komal, Week 5). Nothing is saved: this only shows how the buttons should behave.
document.querySelectorAll('[data-react]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var on = btn.getAttribute('aria-pressed') === 'true';
    var n = btn.querySelector('span');
    btn.setAttribute('aria-pressed', on ? 'false' : 'true');
    n.textContent = parseInt(n.textContent, 10) + (on ? -1 : 1);
  });
});

document.querySelectorAll('[data-toggle-comments]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    btn.closest('.post').querySelector('.comments').classList.toggle('open');
  });
});

document.querySelectorAll('[data-follow]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var on = btn.getAttribute('aria-pressed') === 'true';
    btn.setAttribute('aria-pressed', on ? 'false' : 'true');
    btn.textContent = on ? 'Follow' : 'Following';
    btn.classList.toggle('solid', !on);
  });
});

// Interested / Going: only one can be chosen; choosing it again clears it
document.querySelectorAll('.choice').forEach(function (group) {
  group.querySelectorAll('[data-choice]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var wasOn = btn.getAttribute('aria-pressed') === 'true';
      group.querySelectorAll('[data-choice]').forEach(function (b) { b.setAttribute('aria-pressed', 'false'); });
      if (!wasOn) btn.setAttribute('aria-pressed', 'true');
    });
  });
});

document.querySelectorAll('.chips .chip').forEach(function (chip) {
  chip.addEventListener('click', function () {
    chip.parentNode.querySelectorAll('.chip').forEach(function (c) { c.classList.remove('on'); });
    chip.classList.add('on');
  });
});
