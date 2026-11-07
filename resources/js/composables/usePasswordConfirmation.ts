import { inject } from 'vue';
import type { InjectionKey, Ref } from 'vue';

type PasswordConfirmation = {
    busy: Readonly<Ref<boolean>>;
    run: (action: () => void | Promise<void>) => Promise<void>;
};

export const passwordConfirmationKey: InjectionKey<PasswordConfirmation> =
    Symbol('passwordConfirmation');

export function usePasswordConfirmation(): PasswordConfirmation {
    const confirmation = inject(passwordConfirmationKey);
    if (!confirmation)
        throw new Error('Password confirmation requires AppLayout.');
    return confirmation;
}
