import type { LucideIcon } from '@lucide/vue';
import {
    AppWindow,
    CalendarDays,
    Camera,
    ChartColumn,
    CircleQuestionMark,
    ClipboardList,
    Database,
    FileDown,
    FileImage,
    GalleryHorizontalEnd,
    Image,
    Images,
    LayoutGrid,
    Link2,
    Megaphone,
    Newspaper,
    Scale,
    Type,
    UserRound,
} from '@lucide/vue';
import type { AnyPageBlock, BlockType } from '@/types/blocks';

/**
 * Metadata tampilan blok di editor. Nilai bawaan dan aturan validasi tidak
 * didefinisikan di sini: sumbernya BlockRegistry di server.
 */
export const blockIcons: Record<BlockType, LucideIcon> = {
    HeroBanner: Image,
    NewsGridHybrid: Newspaper,
    AgendaKegiatan: CalendarDays,
    RichText: Type,
    LayananList: ClipboardList,
    AksesCepat: LayoutGrid,
    HeroSlider: Images,
    NewsCarousel: GalleryHorizontalEnd,
    SatuDataDatasets: Database,
    JdihProdukHukum: Scale,
    DokumenTerbaru: FileDown,
    Pengumuman: Megaphone,
    Faq: CircleQuestionMark,
    GaleriFoto: Camera,
    ProfilPimpinan: UserRound,
    TautanTerkait: Link2,
    AngkaKunci: ChartColumn,
    SematanHalaman: AppWindow,
    BerkasTunggal: FileImage,
};

function embedHost(url: string): string | null {
    try {
        return url ? new URL(url).host : null;
    } catch {
        return null;
    }
}

const documentSourceLabels = {
    ppid: 'PPID',
    sakip: 'E-SAKIP',
    semua: 'PPID dan E-SAKIP',
} as const;

const modeLabels = {
    tag: 'tag',
    category: 'kategori',
    search: 'pencarian',
} as const;

/**
 * Ringkasan satu baris isi blok untuk kanvas editor.
 */
export function blockSummary(block: AnyPageBlock): string {
    switch (block.type) {
        case 'HeroBanner':
            return block.props.heading;
        case 'HeroSlider': {
            const parts = [`${block.props.slides.length} slide`];

            if (block.props.autoplay) {
                parts.push(`otomatis tiap ${block.props.interval} detik`);
            }

            return parts.join(' · ');
        }
        case 'NewsGridHybrid':
        case 'NewsCarousel': {
            const parts = [
                `${block.props.limit} berita`,
                block.type === 'NewsCarousel'
                    ? `${block.props.columns} kartu per layar`
                    : `${block.props.columns} kolom`,
            ];

            if (block.props.local_category) {
                parts.push(`kategori lokal: ${block.props.local_category}`);
            }

            if (block.props.fetch_media_center) {
                parts.push(
                    `Media Center: ${block.props.media_center_keyword ?? '?'} (${modeLabels[block.props.media_center_mode]})`,
                );
            }

            return parts.join(' · ');
        }
        case 'AgendaKegiatan':
            return `${block.props.limit} agenda terdekat`;
        case 'SatuDataDatasets':
            return [
                `${block.props.limit} dataset`,
                block.props.organization ?? 'semua organisasi',
            ].join(' · ');
        case 'JdihProdukHukum':
            return [
                `${block.props.limit} produk hukum`,
                block.props.jenis ?? 'semua jenis',
                block.props.status ?? 'semua status',
            ].join(' · ');
        case 'DokumenTerbaru':
            return [
                `${block.props.limit} dokumen`,
                documentSourceLabels[block.props.source],
            ].join(' · ');
        case 'Pengumuman': {
            const parts = [
                block.props.level === 'penting' ? 'Penting' : 'Info',
                block.props.title,
            ];

            if (block.props.expires_on) {
                parts.push(`sampai ${block.props.expires_on}`);
            }

            return parts.join(' · ');
        }
        case 'Faq':
            return `${block.props.items.length} pertanyaan`;
        case 'GaleriFoto':
            return `${block.props.items.length} foto · ${block.props.columns} kolom`;
        case 'ProfilPimpinan':
            return (
                [block.props.name, block.props.position]
                    .filter(Boolean)
                    .join(' · ') || 'Belum diisi'
            );
        case 'TautanTerkait':
            return (
                block.props.items.map((item) => item.label).join(' · ') ||
                'Belum ada tautan'
            );
        case 'AngkaKunci':
            return (
                block.props.items
                    .map((item) => `${item.value} ${item.label}`.trim())
                    .join(' · ') || 'Belum ada angka'
            );
        case 'BerkasTunggal': {
            const { kind, title, image_path, image_alt, file_id } = block.props;

            if (kind === 'pdf') {
                return file_id
                    ? `PDF · ${title || 'berkas terunggah'}`
                    : 'PDF belum diunggah';
            }

            return image_path
                ? `Gambar · ${title || image_alt || 'tanpa judul'}`
                : 'Gambar belum dipilih';
        }
        case 'SematanHalaman': {
            const host = embedHost(block.props.url);

            return host
                ? `${block.props.title || host} · ${host} · ${block.props.height} px`
                : 'Belum ada alamat';
        }
        case 'LayananList':
            return block.props.show_search
                ? `${block.props.limit} layanan · dengan kolom cari`
                : `${block.props.limit} layanan`;
        case 'AksesCepat':
            return (
                block.props.items.map((item) => item.label).join(' · ') ||
                'Belum ada tautan'
            );
        case 'RichText': {
            const text = block.props.html.replace(/<[^>]*>/g, ' ').trim();

            return text ? text.slice(0, 80) : 'Teks kosong';
        }
    }
}
