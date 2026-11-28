import z from 'zod';

export const idSchema = z.string().min(1, 'error.validation.required');

export const passwordSchema = z
    .string()
    .min(8, 'error.validation.password_min_length')
    .max(255)
    .regex(/[a-z]/, 'error.validation.password_lowercase')
    .regex(/[A-Z]/, 'error.validation.password_uppercase')
    .regex(/[0-9]/, 'error.validation.password_number')
    .regex(/[^a-zA-Z0-9]/, 'error.validation.password_special_character');
