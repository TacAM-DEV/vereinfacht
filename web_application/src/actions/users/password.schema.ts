import { z } from 'zod';
import { passwordSchema } from '../base/base.schema';

export const forgotPasswordSchema = z.object({
    email: z.email(),
});

export const resetPasswordSchema = z
    .object({
        token: z
            .string()
            .length(64, 'error.validation.reset_token')
            .regex(/^[a-f0-9]+$/i, 'error.validation.reset_token'),
        email: z.email(),
        password: passwordSchema,
        password_confirmation: z.string(),
    })
    .refine((data) => data.password === data.password_confirmation, {
        path: ['password_confirmation'],
        message: 'error.validation.passwords_do_not_match',
    });
