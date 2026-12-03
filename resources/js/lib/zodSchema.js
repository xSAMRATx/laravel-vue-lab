/*
 * lib/zodSchema.js — a tiny bridge so vee-validate can use a Zod schema (level 19).
 * Why: vee-validate 4 checks forms with a "typed schema" object that has a parse() function.
 * The official @vee-validate/zod bridge only supports Zod 3, so for Zod 4 we write the same thing ourselves.
 * Flow: useForm({ validationSchema: zodSchema(schema) }) → on submit/typing vee-validate calls parse(values)
 *       → Zod checks every rule → we return the errors per field in the format vee-validate wants.
 */
export function zodSchema(schema) {
    return {
        __type: 'VVTypedSchema', // vee-validate looks for this marker

        async parse(values) {
            const result = await schema.safeParseAsync(values);

            if (result.success) {
                return { value: result.data, errors: [] };
            }

            // Zod issue { path: ['title'], message: '...' } → vee-validate error { path: 'title', errors: ['...'] }
            return {
                errors: result.error.issues.map((issue) => ({ path: issue.path.join('.'), errors: [issue.message] })),
            };
        },
    };
}
