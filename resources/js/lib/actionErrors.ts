import { toast } from 'vue-sonner';

/**
 * Shows the first validation message of a form-less action (delete, confirm, issue…) as an error toast, since such
 * actions have no form fields to display errors next to. Pass it as the Inertia visit's `onError`.
 */
export const toastFirstError = (errors: Record<string, string>): void => {
    const message = Object.values(errors)[0];

    if (message) {
        toast.error(message);
    }
};
