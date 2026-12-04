(() => {
    const board = document.querySelector('[data-order-board]');
    if (!board) return;

    const dragLayout = matchMedia('(min-width: 64rem) and (any-pointer: fine)');
    const cards = board.querySelectorAll('[data-board-move]');
    const columns = [...board.querySelectorAll('[data-board-column]')];
    const hint = document.querySelector('[data-board-hint]');
    let moving;
    let destination;

    function clearDropTarget() {
        destination?.classList.remove('is-drop-target');
        destination = undefined;
        moving = undefined;
    }

    function updateDragLayout() {
        clearDropTarget();
        hint.hidden = !dragLayout.matches || cards.length === 0;
        cards.forEach((card) => { card.draggable = dragLayout.matches; });
    }

    board.addEventListener('dragstart', (event) => {
        const card = event.target.closest('[data-board-move][draggable="true"]');
        if (!card) return;
        if (board.querySelector('form[aria-busy="true"]')) {
            event.preventDefault();
            return;
        }
        moving = card;
        destination = columns.find((column) => column.dataset.boardColumn === card.dataset.boardMove);
        if (!destination) return;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', card.id);
        destination.classList.add('is-drop-target');
    });

    board.addEventListener('dragover', (event) => {
        if (!moving || event.target.closest('[data-board-column]') !== destination) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
    });

    board.addEventListener('drop', (event) => {
        if (!moving || event.target.closest('[data-board-column]') !== destination) return;
        event.preventDefault();
        const form = moving.querySelector('form');
        clearDropTarget();
        if (!board.querySelector('form[aria-busy="true"]')) form.requestSubmit();
    });

    board.addEventListener('dragend', clearDropTarget);
    board.addEventListener('keydown', (event) => {
        if (event.defaultPrevented || event.repeat || (event.key !== 'Enter' && event.key !== ' ')) return;
        const button = event.target.closest('[data-board-submit]');
        if (!button || button.disabled) return;
        event.preventDefault();
        button.form.requestSubmit(button);
    });
    dragLayout.addEventListener('change', updateDragLayout);
    updateDragLayout();
    const focused = document.getElementById(location.hash.slice(1));
    if (focused && board.contains(focused)) focused.focus({ preventScroll: true });
})();
