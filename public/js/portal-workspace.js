document.addEventListener('livewire:init', () => {
    Livewire.on('open-new-tab', event => {
        window.open(event.url, '_blank', 'noopener');
    });
});
