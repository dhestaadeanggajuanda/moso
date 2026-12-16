import type { ServiceSummary } from '@/types/blocks';

/**
 * Data situs publik yang dikirim ke tema (App\Support\SiteContext).
 */
export type MenuLink = {
    label: string;
    href: string | null;
    open_in_new_tab: boolean;
    children: MenuLink[];
};

export type SiteContext = {
    name: string;
    tagline: string | null;
    description: string | null;
    /** URL logo; null bila belum diatur di Pengaturan. */
    logos: {
        pemkot: string | null;
        dinas: string | null;
    };
    contact: {
        address: string | null;
        /** Isian "Nomor WhatsApp" (key `contact.phone`) apa adanya; bisa berupa telepon rumah dari data lama. */
        phone: string | null;
        /** Nomor seluler yang sudah dinormalkan server; null bila kosong atau bukan nomor WhatsApp. */
        whatsapp: {
            /** Format internasional tanpa plus, mis. "6281234567890". */
            number: string;
            /** Tautan https://wa.me/<nomor>. */
            url: string;
            /** Tulisan pengelola untuk ditampilkan. */
            display: string;
        } | null;
        email: string | null;
        /** Jam layanan, mis. "Senin–Jumat 07.30–16.00". */
        hours: string | null;
        /** Kanal pengaduan (sudah dicek skemanya di server). */
        complaint_url: string | null;
    };
    social: Partial<Record<'facebook' | 'instagram' | 'youtube', string>>;
    links: {
        home: string;
        /** Indeks berita dinas (/berita). */
        news: string;
        services: string;
        /** Daftar Informasi Publik (/ppid). */
        ppid: string;
        /** Dokumen E-SAKIP (/sakip). */
        sakip: string;
        /** Survei Kepuasan Masyarakat (/survei). */
        survey: string;
        /** Hasil Survei Kepuasan Masyarakat (/survei/hasil). */
        survey_results: string;
    };
    /** Versi moso yang berjalan, mis. "3.18.1" (tanpa awalan "v"); null bila tidak terbaca. */
    version: string | null;
    menus: {
        header: MenuLink[];
        footer: MenuLink[];
    };
};

export type PublicPage = {
    title: string;
    slug: string;
    meta_description: string | null;
};

export type PublicArticle = {
    title: string;
    slug: string;
    /** Alamat lengkap halaman artikel (untuk bagikan dan tag meta). */
    url: string;
    excerpt: string | null;
    /** HTML yang sudah disanitasi server. */
    body: string;
    image_url: string | null;
    image_alt: string | null;
    published_at: string | null;
    author: string;
    categories: { name: string; slug: string }[];
};

/** Detail Standar Pelayanan (Site\ServiceController@show). */
export type PublicService = ServiceSummary & {
    requirements: string[];
    procedure: string[];
    product: string | null;
    complaint_channel: string | null;
    updated_at: string | null;
};

/** Filter kategori di indeks berita (Site\ArticleController@index). */
export type NewsCategoryFilter = {
    name: string;
    slug: string;
    url: string;
};

export type PpidCategoryValue = 'berkala' | 'serta_merta' | 'setiap_saat';

/** Dokumen PPID terbit (PublicDocument::toPublicSummary). Tanpa path storage. */
export type PublicDocumentItem = {
    slug: string;
    title: string;
    description: string | null;
    category: { value: PpidCategoryValue; label: string };
    year: number | null;
    /** Ukuran berkas dalam byte. */
    file_size: number;
    published_at: string | null;
    download_url: string;
};

/** Tab kategori PPID beserta jumlah dokumen terbitnya. */
export type PpidCategoryTab = {
    value: PpidCategoryValue;
    label: string;
    description: string;
    count: number;
    url: string;
};

/** Dokumen E-SAKIP terbit (ESakip::toPublicSummary). Tanpa path storage. */
export type SakipDocumentItem = {
    id: number;
    title: string;
    type: { value: string; label: string };
    year: number;
    /** Ukuran berkas dalam byte. */
    file_size: number;
    published_at: string | null;
    download_url: string;
};

export type SakipYearGroup = {
    year: number;
    documents: SakipDocumentItem[];
};

/**
 * Isi halaman Survei Kepuasan Masyarakat (App\Support\SurveySettings::forPublic).
 * `embed`: formulir SPBE dibuka di jendela (modal); `link`: tombol ke situs lain di tab
 * baru; `closed`: survei belum dibuka atau pengaturannya tidak dapat dipakai.
 */
export type SurveyInfo = {
    mode: 'embed' | 'link' | 'closed';
    /** Alamat formulir SPBE yang sudah dirakit server; hanya pada mode `embed`. */
    embed_url: string | null;
    /** Tautan survei lain (https); hanya pada mode `link`. */
    link_url: string | null;
    /** Nama host sumber survei, untuk teks tombol. */
    host: string | null;
    /** Tautan ke hasil survei; null bila belum ada hasil yang terbit. */
    results_url: string | null;
};

/** Hasil survei terbit (App\Models\SurveyResult::toPublicSummary). Tanpa path storage. */
export type SurveyResultItem = {
    id: number;
    title: string;
    year: number;
    period: { value: string; label: string };
    /** Tanggal terbit, YYYY-MM-DD. */
    published_on: string | null;
    /** Nilai IKM (0 sampai 100); null bila belum diisi. */
    ikm: number | null;
    /** Mutu pelayanan A sampai D, dihitung server dari IKM. */
    quality: { letter: string; label: string } | null;
    highlights: string[];
    image: { url: string; alt: string } | null;
    pdf: { download_url: string; size: number } | null;
};

export type SurveyResultGroup = {
    year: number;
    results: SurveyResultItem[];
};

/** Paginator Laravel (LengthAwarePaginator) seperti yang diserialisasi Inertia. */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
};
