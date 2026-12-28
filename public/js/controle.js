// Error message under each empty or invalid field
document.querySelectorAll('main form').forEach(function (form) {
    if (!form.querySelector('select')) return;
    form.noValidate = true;

    var type = form.querySelector('select[name="type_alerte"]');
    var duree = form.querySelector('[name="duree_retard"]');
    if (type && duree) {
        var maj = function () { duree.required = type.value === 'Delay'; };
        type.addEventListener('change', maj);
        maj();
    }

    // Remove old error messages
    function effacer() {
        form.querySelectorAll('.erreur').forEach(function (m) { m.remove(); });
    }
    form.addEventListener('reset', effacer);
    form.addEventListener('submit', function (ev) {
        effacer();
        form.querySelectorAll('input, select, textarea').forEach(function (c) {
            var vide = c.required && c.value.trim() === '';
            if (!vide && c.validity.valid) return;
            var texte = vide
                ? (c.tagName === 'SELECT' ? 'Please make a selection.' : 'This field is required.')
                : (c.dataset.msg || (c.type === 'number' ? 'Enter a valid positive value.' : 'Invalid value.'));
            var m = document.createElement('small');
            m.className = 'erreur';
            m.style.cssText = 'display:block;color:#e53935';
            m.textContent = texte;
            c.after(m);
            ev.preventDefault();
        });
    });
});
