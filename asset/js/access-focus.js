window.addEventListener('pageshow', () => {
    const field = document.querySelector('.access-content form:not([hidden]) input:not([type="hidden"])');
    field?.focus({preventScroll: true});
    window.scrollTo({top: 0, behavior: 'instant'});
});
