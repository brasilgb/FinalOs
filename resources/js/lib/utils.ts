import { clsx, type ClassValue } from "clsx"
import { twMerge } from "tailwind-merge"

export function cn(...inputs: ClassValue[]) {
  return twMerge(clsx(inputs))
}

/** Administrador (roles = 1) ou usuário root. */
export function isAdmin(user?: { roles?: number | string; is_root?: boolean | number } | null): boolean {
    return !!user && (Number(user.roles) === 1 || !!user.is_root);
}
