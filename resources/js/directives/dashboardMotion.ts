import type { ObjectDirective } from 'vue';

const effects = {
    horizontal: {
        frames: [{ clipPath: 'inset(0 70% 0 0)' }, { clipPath: 'inset(0)' }],
        duration: 380,
    },
    vertical: {
        frames: [{ clipPath: 'inset(72% 0 0)' }, { clipPath: 'inset(0)' }],
        duration: 380,
    },
    ring: {
        frames: [
            { opacity: 0.65, scale: '0.96' },
            { opacity: 1, scale: '1' },
        ],
        duration: 320,
    },
    refresh: {
        frames: [{ opacity: 0.72 }, { opacity: 1 }],
        duration: 235,
    },
} satisfies Record<string, { frames: Keyframe[]; duration: number }>;

type Effect = keyof typeof effects;
const animations = new WeakMap<HTMLElement, Animation>();

function play(element: HTMLElement, effect: Effect) {
    animations.get(element)?.cancel();

    const { matches: reducedMotion } = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    );
    if (reducedMotion && effect !== 'refresh') return;

    const { frames, duration } = effects[effect];
    const animation = element.animate(frames, {
        duration: reducedMotion ? 120 : duration,
        easing: 'cubic-bezier(0.16, 1, 0.3, 1)',
    });

    animations.set(element, animation);
    animation.onfinish = () => {
        if (animations.get(element) === animation) animations.delete(element);
    };
}

export const vDashboardMotion: ObjectDirective<
    HTMLElement,
    unknown,
    never,
    Effect
> = {
    mounted(element, { arg = 'refresh' }) {
        if (arg !== 'refresh') play(element, arg);
    },
    updated(element, { arg = 'refresh', value, oldValue }) {
        if (value !== oldValue) play(element, arg);
    },
    beforeUnmount(element) {
        animations.get(element)?.cancel();
        animations.delete(element);
    },
};
