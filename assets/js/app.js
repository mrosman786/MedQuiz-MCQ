// MedQuiz — small client-side helpers.
(function(){
    'use strict';

    // Chip groups: clicking a chip selects it and writes the value into a hidden input.
    document.querySelectorAll('[data-chips]').forEach(group => {
        const targetName = group.dataset.target;
        const target = targetName ? group.querySelector(`input[name="${targetName}"]`)
                                  || document.querySelector(`input[name="${targetName}"]`) : null;
        group.addEventListener('click', e => {
            const chip = e.target.closest('.chip');
            if (!chip || !group.contains(chip)) return;
            group.querySelectorAll('.chip').forEach(c => c.classList.remove('is-on'));
            chip.classList.add('is-on');
            if (target) target.value = chip.dataset.value;
            group.dispatchEvent(new CustomEvent('chip:change', { detail: chip.dataset.value }));
        });
    });

    // Quiz option selection (uncommitted attempts only).
    document.querySelectorAll('[data-quiz-form] .opt').forEach(opt => {
        opt.addEventListener('click', () => {
            const form = opt.closest('[data-quiz-form]');
            form.querySelectorAll('.opt').forEach(o => o.classList.remove('is-selected'));
            opt.classList.add('is-selected');
            const radio = opt.querySelector('input[type=radio]');
            if (radio) radio.checked = true;
        });
    });

    // Score ring — animate the conic gradient on load.
    document.querySelectorAll('.score-ring').forEach(ring => {
        const target = parseFloat(ring.dataset.pct || '0');
        let start = null;
        const dur = 900;
        function frame(t){
            if (!start) start = t;
            const k = Math.min(1, (t - start) / dur);
            const eased = 1 - Math.pow(1 - k, 3);
            ring.style.setProperty('--pct', (target * eased).toFixed(2));
            if (k < 1) requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    });

    // Form-level guard: prevent double submit.
    document.querySelectorAll('form[data-once]').forEach(f => {
        f.addEventListener('submit', () => {
            f.querySelectorAll('button[type=submit]').forEach(b => {
                b.disabled = true;
                b.dataset.label = b.textContent;
                b.textContent = 'Working…';
            });
        });
    });
})();
