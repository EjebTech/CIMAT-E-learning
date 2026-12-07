document.addEventListener('change', (event) => {
    const input = event.target;

    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.dataset.maxMb) {
        return;
    }

    const maxBytes = Number(input.dataset.maxMb) * 1024 * 1024;
    const file = input.files[0];
    let error = input.parentElement.querySelector('.file_error');

    if (file && file.size > maxBytes) {
        if (!error) {
            error = document.createElement('small');
            error.className = 'file_error';
            error.style.cssText = 'display:block;margin-top:.25rem;color:#b42318;font-size:.8rem;';
            input.insertAdjacentElement('afterend', error);
        }

        const sizeInMb = (file.size / 1024 / 1024).toFixed(1).replace('.', ',');
        error.textContent = `Ce fichier fait ${sizeInMb} Mo : il dépasse la taille maximale de ${input.dataset.maxMb} Mo.`;
        input.value = '';

        return;
    }

    error?.remove();
});
