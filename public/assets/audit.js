'use strict';

const navigation = document.querySelector('#navigation-drawer');
const menuButton = document.querySelector('[data-menu-open]');
if (navigation && menuButton && typeof navigation.showModal === 'function') {
    document.querySelector('[data-menu-fallback]').hidden = true;
    menuButton.hidden = false;
    menuButton.addEventListener('click', () => navigation.showModal());
    navigation.addEventListener('click', (event) => {
        if (event.target === navigation) navigation.close();
    });
}

const nextActivity = document.querySelector('.activity-next .pixel-dissolve');
if (nextActivity) {
    const columns = 20;
    const rows = 4;
    const tiles = document.createElement('span');
    tiles.className = 'pixel-dissolve-tiles';
    tiles.setAttribute('aria-hidden', 'true');
    tiles.style.setProperty('--pixel-columns', columns);
    for (let index = 0; index < columns * rows; index++) {
        const tile = document.createElement('span');
        tile.style.setProperty('--pixel-delay', Math.floor(Math.random() * 220) + 'ms');
        tiles.append(tile);
    }
    nextActivity.prepend(tiles);
}

for (const trace of document.querySelectorAll('[data-trace]')) {
    if (!trace.querySelector('[data-state="ok"], [data-state="stop"]')) continue;

    const replay = document.createElement('button');
    replay.className = 'secondary';
    replay.type = 'button';
    replay.textContent = 'Rejouer le trajet';
    trace.after(replay);

    const play = () => {
        trace.classList.remove('trace-playing');
        requestAnimationFrame(() => {
            requestAnimationFrame(() => trace.classList.add('trace-playing'));
        });
    };
    replay.addEventListener('click', play);
    play();
}
