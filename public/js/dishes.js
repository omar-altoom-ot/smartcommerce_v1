const dishForm = document.querySelector('.smart-form[data-guest]');
if (dishForm) {
    const prompt = dishForm.elements.prompt;
    const servings = dishForm.elements.servings;
    const status = dishForm.querySelector('[data-preparing]');
    const draftKey = 'smartcommerce-dish-draft';
    try {
        const draft = JSON.parse(sessionStorage.getItem(draftKey));
        if (draft && !prompt.value) {
            prompt.value = draft.prompt;
            servings.value = draft.servings;
        }
        if (dishForm.dataset.guest === '0') sessionStorage.removeItem(draftKey);
    } catch {}
    document.querySelectorAll('[data-step]').forEach(button => {
        button.addEventListener('click', () => {
            if (button.dataset.step === '1') servings.stepUp();
            else servings.stepDown();
        });
    });
    document.querySelectorAll('[data-dish]').forEach(button => {
        button.addEventListener('click', () => {
            if (dishForm.dataset.busy) return;
            prompt.value = button.dataset.dish;
            dishForm.scrollIntoView({ block: 'center' });
            dishForm.requestSubmit();
        });
    });
    dishForm.addEventListener('submit', event => {
        if (dishForm.dataset.guest === '1') {
            event.preventDefault();
            try { sessionStorage.setItem(draftKey, JSON.stringify({prompt: prompt.value, servings: servings.value})); } catch {}
            location.assign(dishForm.dataset.login);
            return;
        }
        if (dishForm.dataset.busy) { event.preventDefault(); return; }
        dishForm.dataset.busy = '1';
        status.textContent = document.documentElement.lang === 'ar'
            ? 'عم نجهّز مكونات ' + prompt.value + '…'
            : 'Finding ingredients for ' + prompt.value + '…';
        status.hidden = false;
    });
    window.addEventListener('pageshow', () => { delete dishForm.dataset.busy; status.hidden = true; });
}

const resultForm = document.querySelector('.results-form');
if (resultForm) {
    function updateResults() {
        let cents = 0;
        let selected = 0;
        resultForm.querySelectorAll('.result-group').forEach(group => {
            const alternative = group.querySelector('[data-alternative]');
            group.querySelectorAll('.result-item').forEach(row => {
                const checkbox = row.querySelector('[type=checkbox]');
                const quantity = row.querySelector('[type=number]');
                row.hidden = Boolean(alternative && checkbox.value !== alternative.value);
                checkbox.disabled = row.hidden;
                quantity.disabled = row.hidden || !checkbox.checked;
                quantity.required = !quantity.disabled;
                if (!quantity.disabled) {
                    selected++;
                    if (quantity.validity.valid) cents += Number(row.dataset.price) * Number(quantity.value);
                }
            });
        });
        resultForm.querySelector('[data-total]').value = (cents / 100).toFixed(2);
        const submit = resultForm.querySelector('[type=submit]');
        if (submit) submit.disabled = selected === 0;
    }
    resultForm.addEventListener('change', event => {
        if (event.target.matches('[data-alternative]')) {
            const group = event.target.closest('.result-group');
            const previous = group.querySelector('.result-item:not([hidden])');
            const included = previous.querySelector('[type=checkbox]').checked;
            const quantity = previous.querySelector('[type=number]').valueAsNumber;
            group.querySelectorAll('.result-item').forEach(row => {
                const box = row.querySelector('[type=checkbox]');
                box.checked = included && box.value === event.target.value;
                if (box.value === event.target.value && Number.isInteger(quantity)) {
                    const input = row.querySelector('[type=number]');
                    input.value = Math.max(Number(input.min), Math.min(quantity, Number(input.max)));
                }
            });
        }
        updateResults();
    });
    resultForm.addEventListener('input', event => {
        if (!event.target.matches('[data-alternative]')) updateResults();
    });
    window.addEventListener('pageshow', updateResults);
    updateResults();
}
