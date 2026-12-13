import type { SiteContext } from '@/types/site';

export type ContactPhoneLink = {
    href: string;
    /** Teks yang ditampilkan: tulisan pengelola apa adanya. */
    label: string;
    /** true = tautan wa.me (buka di tab baru); false = nomor biasa lewat tel:. */
    whatsapp: boolean;
};

/**
 * Tautan kontak telepon situs. Key pengaturan tetap `contact.phone`, tetapi
 * isinya kini nomor WhatsApp: server (App\Support\WhatsAppNumber) sudah
 * menormalkan nomor 08xx, +62, dan 62 menjadi tautan wa.me. Nomor lama yang
 * bukan nomor seluler (mis. telepon rumah) tetap tampil sebagai teks lewat
 * tel:, seperti sebelumnya.
 */
export function contactPhone(
    contact: SiteContext['contact'],
): ContactPhoneLink | null {
    if (contact.whatsapp) {
        return {
            href: contact.whatsapp.url,
            label: contact.whatsapp.display,
            whatsapp: true,
        };
    }

    const label = contact.phone?.trim() ?? '';
    const dialable = label.replace(/[^\d+]/g, '');

    return dialable !== ''
        ? { href: `tel:${dialable}`, label, whatsapp: false }
        : null;
}

export function hasContactPhone(contact: SiteContext['contact']): boolean {
    return contactPhone(contact) !== null;
}
