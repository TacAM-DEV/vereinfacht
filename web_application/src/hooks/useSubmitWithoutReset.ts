'use client';

import { FormEvent, useTransition } from 'react';

/**
 * Submits a form to an action (e.g. the dispatch function of
 * useActionState) without `<form action>`: React resets a form after its
 * action has run, which replaced the entered values by the default values
 * whenever the action returned validation errors (#36, #39).
 *
 * Usage: `<form onSubmit={handleSubmit}>`, `isPending` for the submit button
 * (useFormStatus only works with `<form action>`).
 */
export function useSubmitWithoutReset(action: (formData: FormData) => void) {
    const [isPending, startTransition] = useTransition();

    function handleSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        // includes name/value of the clicked submit button, like a native submit
        const submitter = (event.nativeEvent as SubmitEvent).submitter;
        const formData = new FormData(event.currentTarget, submitter);

        startTransition(() => action(formData));
    }

    return { handleSubmit, isPending };
}
