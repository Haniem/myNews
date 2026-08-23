export type ValidationErrors = Record<string, string[]>
export function validationErrors(error: any): ValidationErrors { return error?.response?.status === 422 ? (error.response.data?.errors ?? {}) : {} }
export function firstError(errors: ValidationErrors, field: string): string { return errors[field]?.[0] ?? '' }
export function errorMessage(error: any, fallback: string): string { const errors = validationErrors(error); return Object.values(errors)[0]?.[0] ?? error?.response?.data?.message ?? fallback }
