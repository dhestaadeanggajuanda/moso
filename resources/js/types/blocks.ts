/**
 * Skema JSON blok Page Builder, dipakai bersama oleh editor (Builder) dan
 * komponen tema (Themes/*). Harus selaras dengan App\Services\PageBuilder\Blocks\*.
 */

export type MediaCenterMode = 'tag' | 'category' | 'search';

export type NewsGridHybridProps = {
    title: string | null;
    limit: number;
    columns: 2 | 3 | 4;
    local_category: string | null;
    fetch_media_center: boolean;
    media_center_keyword: string | null;
    media_center_mode: MediaCenterMode;
};

export type HeroBannerProps = {
    heading: string;
    subheading: string | null;
    cta_label: string | null;
    cta_url: string | null;
    variant: 'primary' | 'muted';
    /** Path hasil unggahan (page-builder/...); URL-nya ada di data.image_url. */
    image_path: string | null;
    image_alt: string | null;
    /** Tampilkan kolom "Cari layanan" di banner. */
    show_search: boolean;
};

export type AgendaKegiatanProps = {
    title: string | null;
    limit: number;
};

export type LayananListProps = {
    title: string | null;
    limit: number;
    show_search: boolean;
};

export type AksesCepatIcon =
    | 'layanan'
    | 'pengaduan'
    | 'dokumen'
    | 'laporan'
    | 'kontak'
    | 'berita'
    | 'agenda'
    | 'lokasi';

export type AksesCepatItem = {
    label: string;
    url: string;
    icon: AksesCepatIcon;
};

export type AksesCepatProps = {
    title: string | null;
    items: AksesCepatItem[];
};

/** Satu slide HeroSlider. Foto disimpan sebagai path; URL-nya di data.images. */
export type HeroSlide = {
    heading: string;
    subheading: string | null;
    cta_label: string | null;
    cta_url: string | null;
    image_path: string | null;
    image_alt: string | null;
};

export type HeroSliderProps = {
    slides: HeroSlide[];
    /** Bergeser otomatis; tema tetap menyediakan tombol jeda. */
    autoplay: boolean;
    /** Jeda antarslide dalam detik (5–15). */
    interval: number;
    show_search: boolean;
};

/** Sama dengan NewsGridHybrid; columns = kartu terlihat di desktop. */
export type NewsCarouselProps = NewsGridHybridProps;

export type RichTextProps = {
    /** HTML yang sudah disanitasi server. */
    html: string;
};

export type SatuDataDatasetsProps = {
    title: string | null;
    limit: number;
    columns: 2 | 3;
    /** Nama organisasi di CKAN; null = semua organisasi. */
    organization: string | null;
};

export type JdihProdukHukumProps = {
    title: string | null;
    limit: number;
    /** Kode jenis peraturan di JDIH; null = semua jenis. */
    jenis: string | null;
    /** null = semua status. */
    status: 'berlaku' | 'tidak-berlaku' | null;
};

export type DokumenTerbaruSource = 'ppid' | 'sakip' | 'semua';

export type DokumenTerbaruProps = {
    title: string | null;
    source: DokumenTerbaruSource;
    limit: number;
};

export type PengumumanLevel = 'info' | 'penting';

export type PengumumanProps = {
    title: string;
    /** Teks polos. */
    body: string;
    level: PengumumanLevel;
    link_label: string | null;
    link_url: string | null;
    /** Tanggal terakhir tampil (YYYY-MM-DD, sampai akhir hari); null = tanpa batas. */
    expires_on: string | null;
};

export type FaqItem = {
    question: string;
    /** Teks polos; baris kosong memisahkan paragraf. */
    answer: string;
};

export type FaqProps = {
    title: string | null;
    items: FaqItem[];
};

export type GaleriFotoItem = {
    /** Path unggahan atau Pustaka Media; URL-nya di data.images. */
    image_path: string | null;
    /** Wajib: dibaca pembaca layar. */
    image_alt: string | null;
    caption: string | null;
};

export type GaleriFotoProps = {
    title: string | null;
    columns: 2 | 3 | 4;
    items: GaleriFotoItem[];
};

export type ProfilPimpinanProps = {
    title: string | null;
    name: string;
    position: string;
    /** Path foto; URL-nya di data.photo_url. */
    photo_path: string | null;
    /** Kosong = tema memakai "Foto {nama}". */
    photo_alt: string | null;
    /** Teks polos; baris kosong memisahkan paragraf. */
    greeting: string | null;
    vision: string | null;
    missions: string[];
};

export type TautanTerkaitIcon =
    | 'situs'
    | 'pengaduan'
    | 'hukum'
    | 'data'
    | 'dokumen'
    | 'layanan'
    | 'kontak'
    | 'berita';

export type TautanTerkaitItem = {
    label: string;
    url: string;
    description: string | null;
    icon: TautanTerkaitIcon;
};

export type TautanTerkaitProps = {
    title: string | null;
    items: TautanTerkaitItem[];
};

export type AngkaKunciIcon =
    | 'pengguna'
    | 'layanan'
    | 'dokumen'
    | 'anggaran'
    | 'wilayah'
    | 'waktu'
    | 'kepuasan'
    | 'data';

export type AngkaKunciItem = {
    /** Teks bebas, mis. "12.480" atau "98%". */
    value: string;
    label: string;
    description: string | null;
    icon: AngkaKunciIcon;
};

export type AngkaKunciProps = {
    title: string | null;
    /** Periode atau sumber data, mis. "Data per Desember 2026". */
    note: string | null;
    items: AngkaKunciItem[];
};

export type SematanHalamanProps = {
    /** Judul blok sekaligus nama bingkai untuk pembaca layar (wajib bila ada alamat). */
    title: string;
    /** false = judul hanya dibaca pembaca layar. */
    show_title: boolean;
    /** Alamat https dari situs yang didaftarkan admin server (CSP_FRAME_SRC); kosong = blok tidak tampil. */
    url: string;
    /** Tinggi bingkai dalam piksel, 200 sampai 1600. */
    height: number;
};

export type BerkasTunggalKind = 'gambar' | 'pdf';

export type BerkasTunggalProps = {
    kind: BerkasTunggalKind;
    /** Judul di atas gambar, atau judul kartu PDF (kosong = nama berkas). */
    title: string | null;
    /** Keterangan gambar, atau uraian singkat di kartu PDF. */
    description: string | null;
    /** Hanya dipakai bila kind = gambar. */
    image_path: string | null;
    /** Wajib bila ada gambar (WCAG 1.1.1). */
    image_alt: string | null;
    /** uuid berkas PDF di bucket privat; path penyimpanan tidak pernah dikirim ke peramban. */
    file_id: string | null;
};

export type BlockPropsMap = {
    HeroBanner: HeroBannerProps;
    NewsGridHybrid: NewsGridHybridProps;
    AgendaKegiatan: AgendaKegiatanProps;
    RichText: RichTextProps;
    LayananList: LayananListProps;
    AksesCepat: AksesCepatProps;
    HeroSlider: HeroSliderProps;
    NewsCarousel: NewsCarouselProps;
    SatuDataDatasets: SatuDataDatasetsProps;
    JdihProdukHukum: JdihProdukHukumProps;
    DokumenTerbaru: DokumenTerbaruProps;
    Pengumuman: PengumumanProps;
    Faq: FaqProps;
    GaleriFoto: GaleriFotoProps;
    ProfilPimpinan: ProfilPimpinanProps;
    TautanTerkait: TautanTerkaitProps;
    AngkaKunci: AngkaKunciProps;
    SematanHalaman: SematanHalamanProps;
    BerkasTunggal: BerkasTunggalProps;
};

export type BlockType = keyof BlockPropsMap;

export type PageBlock<T extends BlockType = BlockType> = {
    id: string;
    type: T;
    props: BlockPropsMap[T];
};

/** Union terdiskriminasi atas `type`. */
export type AnyPageBlock = { [K in BlockType]: PageBlock<K> }[BlockType];

export type BlockCatalogEntry = {
    type: BlockType;
    label: string;
    description: string;
    defaults: BlockPropsMap[BlockType];
};

/** Berita ternormalisasi (App\Services\News\NewsItem). Semua teks polos. */
export type NewsItem = {
    id: string;
    source: 'local' | 'media_center';
    title: string;
    excerpt: string | null;
    url: string;
    image_url: string | null;
    image_alt: string | null;
    published_at: string | null;
};

export type AgendaItem = {
    id: number;
    title: string;
    location: string | null;
    organizer: string | null;
    start_at: string;
    end_at: string | null;
};

/** Ringkasan layanan publik (Service::toPublicSummary). */
export type ServiceSummary = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    processing_time: string;
    cost: string;
    is_free: boolean;
    url: string;
};

/** Dokumen PPID atau E-SAKIP untuk blok Dokumen Terbaru. Unduhan lewat route aplikasi. */
export type DocumentItem = {
    id: string;
    source: 'ppid' | 'sakip';
    title: string;
    description: string | null;
    /** Kategori (PPID) atau jenis dokumen (E-SAKIP). */
    badge: string;
    year: number | null;
    file_size: number;
    published_at: string | null;
    download_url: string;
};

/** Dataset Satu Data ternormalisasi (App\Services\SatuData\DatasetItem). Semua teks polos. */
export type DatasetItem = {
    id: string;
    title: string;
    description: string | null;
    organization_title: string;
    /** Huruf besar, maksimal 4 (mis. CSV, XLSX). */
    formats: string[];
    resource_count: number;
    updated_at: string | null;
    /** Halaman dataset di portal Satu Data. */
    url: string;
};

/** Produk hukum JDIH ternormalisasi (App\Services\Jdih\LegalDocumentItem). Semua teks polos. */
export type LegalDocumentItem = {
    id: string;
    title: string;
    jenis: string | null;
    nomor: string | null;
    tahun: number | null;
    status: 'berlaku' | 'tidak-berlaku' | null;
    /** Tanggal penetapan (Y-m-d), tanpa jam. */
    enacted_at: string | null;
    url: string;
};

/** Data yang disuntikkan BlockHydrator saat render, per tipe blok. */
export type BlockDataMap = {
    HeroBanner: { image_url: string | null; search_url: string } | null;
    NewsGridHybrid: {
        items: NewsItem[];
        /** Indeks berita dinas, dengan filter kategori blok bila ada. */
        index_url: string;
    } | null;
    AgendaKegiatan: { items: AgendaItem[] } | null;
    RichText: null;
    LayananList: {
        items: ServiceSummary[];
        total: number;
        index_url: string;
    } | null;
    AksesCepat: null;
    HeroSlider: {
        /** URL foto per slide, urutan sama dengan props.slides. */
        images: (string | null)[];
        search_url: string;
    } | null;
    NewsCarousel: BlockDataMap['NewsGridHybrid'];
    SatuDataDatasets: {
        items: DatasetItem[];
        /** Daftar dataset di portal Satu Data (dengan filter organisasi blok bila ada). */
        index_url: string;
    } | null;
    JdihProdukHukum: {
        items: LegalDocumentItem[];
        /** Daftar produk hukum di situs JDIH. */
        index_url: string;
    } | null;
    DokumenTerbaru: {
        items: DocumentItem[];
        /** Tautan "lihat semua": satu per sumber yang dipilih. */
        links: { label: string; url: string }[];
    } | null;
    /** `active` false setelah tanggal kedaluwarsa: tema tidak merender apa pun. */
    Pengumuman: { active: boolean } | null;
    Faq: null;
    GaleriFoto: {
        /** URL foto per butir, urutan sama dengan props.items; null = path tidak valid. */
        images: (string | null)[];
    } | null;
    ProfilPimpinan: { photo_url: string | null } | null;
    TautanTerkait: null;
    AngkaKunci: null;
    /**
     * `embeddable` dihitung ulang tiap render: false bila host sudah dicabut dari
     * CSP_FRAME_SRC, maka tema menampilkan tautan biasa, bukan bingkai.
     */
    SematanHalaman: { embeddable: boolean; host: string } | null;
    /**
     * Salah satu dari `image` dan `file` terisi, sesuai props.kind. `width`/`height` ada bila gambar
     * tercatat di Pustaka Media (untuk menyisakan ruang saat memuat). `file.url` selalu alamat
     * relatif ke rute unduh aplikasi.
     */
    BerkasTunggal: {
        image: {
            url: string;
            width: number | null;
            height: number | null;
        } | null;
        file: { name: string; size: number; url: string } | null;
    } | null;
};

export type HydratedBlock<T extends BlockType = BlockType> = PageBlock<T> & {
    data: BlockDataMap[T];
};
