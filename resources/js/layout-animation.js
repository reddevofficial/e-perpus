/**
 * Layout animation for Livewire updates (FLIP).
 *
 * Elements with a `data-layout-id` glide from their old place to the new one
 * when a component re-renders; new ones fade in, removed ones fade out where
 * they were. Two elements that share an id before and after the update count as
 * one, so a marker can travel between buttons. Add `data-layout-size` to let
 * its width follow as well.
 *
 * Only transform and opacity move (plus the width of such a marker), a new
 * update takes over from wherever the running one is, and nothing moves for
 * visitors who prefer reduced motion.
 */
const MOVE = { duration: 450, easing: 'cubic-bezier(0.16, 1, 0.3, 1)' };
const ENTER = { duration: 320, easing: 'cubic-bezier(0.16, 1, 0.3, 1)' };
const LEAVE = { duration: 160, easing: 'ease-out' };
const STAGGER = 25;

const snapshots = new WeakMap();
const running = new WeakMap();

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const onScreen = (rect) => rect.bottom > 0 && rect.top < window.innerHeight;

function animate(element, keyframes, options) {
    const animation = element.animate(keyframes, options);

    running.set(element, animation);

    return animation;
}

/** Where everything is right now, halfway through an animation included. */
function measure(root) {
    const items = new Map();

    root.querySelectorAll('[data-layout-id]').forEach((element) => {
        items.set(element.dataset.layoutId, {
            element,
            rect: element.getBoundingClientRect(),
            opacity: Number(getComputedStyle(element).opacity),
        });
    });

    return items;
}

/** Fade a copy out on the spot; the real element is already gone. */
function leave({ element, rect, opacity }) {
    const copy = element.cloneNode(true);
    const ghost = document.createElement('div');

    // Keeps Alpine and Livewire from bringing the copy to life.
    ghost.setAttribute('x-ignore', '');
    ghost.setAttribute('aria-hidden', 'true');
    ghost.inert = true;
    copy.querySelectorAll('img').forEach((image) => {
        image.loading = 'eager';
        image.decoding = 'sync';
    });
    copy.style.margin = '0';
    Object.assign(ghost.style, {
        position: 'fixed',
        top: `${rect.top}px`,
        left: `${rect.left}px`,
        width: `${rect.width}px`,
        pointerEvents: 'none',
    });
    ghost.append(copy);
    document.body.append(ghost);

    const animation = ghost.animate([{ opacity }, { opacity: 0, transform: 'scale(0.96)' }], { ...LEAVE, fill: 'forwards' });

    animation.onfinish = animation.oncancel = () => ghost.remove();
}

function play(root, before) {
    // Let go of running animations first, so the final layout is measured.
    root.querySelectorAll('[data-layout-id]').forEach((element) => running.get(element)?.cancel());

    const after = measure(root);
    let entering = 0;

    after.forEach(({ element, rect }, id) => {
        const old = before.get(id);

        if (!old) {
            if (onScreen(rect)) {
                animate(
                    element,
                    [{ opacity: 0, transform: 'translateY(12px) scale(0.96)' }, { opacity: 1, transform: 'none' }],
                    { ...ENTER, delay: 60 + entering++ * STAGGER, fill: 'backwards' },
                );
            }

            return;
        }

        const x = old.rect.left - rect.left;
        const y = old.rect.top - rect.top;
        const resizes = 'layoutSize' in element.dataset && Math.abs(old.rect.width - rect.width) > 0.5;
        const moves = Math.abs(x) > 0.5 || Math.abs(y) > 0.5;

        if ((!moves && !resizes && old.opacity === 1) || (!onScreen(old.rect) && !onScreen(rect))) {
            return;
        }

        const from = { transform: `translate(${x}px, ${y}px)`, opacity: old.opacity };
        const to = { transform: 'none', opacity: 1 };

        if (resizes) {
            from.width = `${old.rect.width}px`;
            to.width = `${rect.width}px`;
        }

        animate(element, [from, to], MOVE);
    });

    before.forEach((old, id) => {
        if (!after.has(id) && !old.element.isConnected && onScreen(old.rect)) {
            leave(old);
        }
    });
}

document.addEventListener('livewire:init', () => {
    window.Livewire.hook('morph', ({ el }) => {
        if (!reducedMotion() && el.querySelector('[data-layout-id]')) {
            snapshots.set(el, measure(el));
        }
    });

    window.Livewire.hook('morphed', ({ el }) => {
        const before = snapshots.get(el);

        snapshots.delete(el);

        if (before) {
            play(el, before);
        }
    });
});

/**
 * The same across `wire:navigate`, which replaces the whole page and would cut
 * every CSS transition short. An element with a `data-carry` id hands its
 * transitions to its counterpart on the next page, which resumes them at the
 * same moment; one that had not started yet runs from the old look to the new.
 */
const CARRIED = ['translate', 'scale', 'opacity', 'color', 'visibility'];

const look = (element) => {
    const style = getComputedStyle(element);

    return Object.fromEntries(CARRIED.map((property) => [property, style[property]]));
};

function carry(element, { transitions, before }) {
    if (transitions.length > 0) {
        transitions.forEach(({ keyframes, timing, currentTime }) => {
            element.animate(keyframes, timing).currentTime = currentTime;
        });

        return;
    }

    const after = look(element);
    const changed = CARRIED.filter((property) => before[property] !== after[property]);

    if (changed.length === 0) {
        return;
    }

    const { transitionDuration, transitionTimingFunction } = getComputedStyle(element);

    element.animate(Object.fromEntries(changed.map((property) => [property, [before[property], after[property]]])), {
        duration: parseFloat(transitionDuration) * 1000,
        easing: transitionTimingFunction.match(/^[\w-]+(\([^)]*\))?/)[0],
    });
}

document.addEventListener('livewire:navigating', ({ detail }) => {
    if (reducedMotion()) {
        return;
    }

    const leaving = new Map();

    document.querySelectorAll('[data-carry]').forEach((element) => {
        leaving.set(element.dataset.carry, {
            before: look(element),
            transitions: element.getAnimations().map((animation) => ({
                keyframes: animation.effect.getKeyframes(),
                timing: animation.effect.getTiming(),
                currentTime: animation.currentTime,
            })),
        });
    });

    detail.onSwap(() => {
        document.querySelectorAll('[data-carry]').forEach((element) => {
            if (leaving.has(element.dataset.carry)) {
                carry(element, leaving.get(element.dataset.carry));
            }
        });
    });
});
