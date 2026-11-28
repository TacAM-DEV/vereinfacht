import { File } from 'node:buffer';
import z from 'zod';
import { idSchema } from '../base/base.schema';

export const importStatementsSchema = z.object({
    financeAccountId: idSchema,
    file: z
        .any()
        .or(z.instanceof(File))
        .transform((file) => file as File)
        .superRefine((file, ctx) => {
            // no file chosen: the browser sends an empty file without name
            if (!file || !file.size) {
                ctx.addIssue({
                    code: 'custom',
                    message: 'error.validation.required',
                    path: ['file'],
                });

                return;
            }

            if (file.size >= 5 * 1024 * 1024) {
                ctx.addIssue({
                    code: 'custom',
                    message: 'error.validation.file_too_large',
                    path: ['file'],
                });
            }

            const allowedTypes = [
                'application/octet-stream',
                'application/x-sta',
                'application/x-mta',
                'text/plain',
                'application/mt940',
                'application/xml',
                'text/xml',
            ];

            const fileName = file.name.toLowerCase();
            const hasValidExtension =
                fileName.endsWith('.sta') ||
                fileName.endsWith('.mta') ||
                fileName.endsWith('.mt940') ||
                fileName.endsWith('.xml') ||
                fileName.endsWith('.txt');

            if (!allowedTypes.includes(file.type) && !hasValidExtension) {
                ctx.addIssue({
                    code: 'custom',
                    message: 'error.validation.file_type_not_supported',
                    path: ['file'],
                });
            }
        }),
});
