<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: logika buka-tutup menu dan aksesibilitas
    keyboard (Esc, fokus kembali ke tombol) ada di sana.
-->
<script setup lang="ts">
import {
    ChevronDown,
    Compass,
    Landmark,
    Mail,
    Megaphone,
    Menu,
    Phone,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import type { MenuLink, SiteContext } from '@/types/site';
import FestivalToggle from './FestivalToggle.vue';
import { pathOf } from './format';
import SiteBrand from './SiteBrand.vue';
import SiteLink from './SiteLink.vue';

const props = defineProps<{
    site: SiteContext;
    currentPath?: string | null;
}>();

const mobileOpen = ref(false);
const openIndex = ref<number | null>(null);
const desktopNav = ref<HTMLElement | null>(null);
const menuButton = ref<HTMLButtonElement | null>(null);

const currentPathname = computed(() =>
    pathOf(props.currentPath, props.site.links.home),
);
const phoneHref = computed(() =>
    props.site.contact.phone
        ? `tel:${props.site.contact.phone.replace(/[^\d+]/g, '')}`
        : null,
);

function isCurrent(link: MenuLink): boolean {
    const path = pathOf(link.href, props.site.links.home);

    return path !== null && path === currentPathname.value;
}

function containsCurrent(link: MenuLink): boolean {
    return link.children.some(
        (child) => isCurrent(child) || containsCurrent(child),
    );
}

function toggleDropdown(index: number): void {
    openIndex.value = openIndex.value === index ? null : index;
}

/** Tutup dropdown saat fokus keyboard keluar dari item menu tersebut. */
function onItemFocusOut(event: FocusEvent, index: number): void {
    const item = event.currentTarget as HTMLElement;

    if (
        openIndex.value === index &&
        !item.contains(event.relatedTarget as Node | null)
    ) {
        openIndex.value = null;
    }
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key !== 'Escape') {
        return;
    }

    if (openIndex.value !== null) {
        const trigger = desktopNav.value?.querySelector<HTMLElement>(
            `[data-menu-trigger="${openIndex.value}"]`,
        );
        openIndex.value = null;
        trigger?.focus();
    } else if (mobileOpen.value) {
        mobileOpen.value = false;
        menuButton.value?.focus();
    }
}

function onDocumentClick(event: MouseEvent): void {
    if (
        openIndex.value !== null &&
        !desktopNav.value?.contains(event.target as Node)
    ) {
        openIndex.value = null;
    }
}

onMounted(() => {
    document.addEventListener('keydown', onKeydown);
    document.addEventListener('click', onDocumentClick);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown);
    document.removeEventListener('click', onDocumentClick);
});
</script>

<template>
    <header class="bg-paper/95 sticky top-0 z-30 backdrop-blur">
        <!-- Strip situs resmi -->
        <div class="bg-malam text-canvas">
            <div
                class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-1.5 text-xs sm:px-6 sm:text-sm lg:px-8"
            >
                <p class="flex items-center gap-2">
                    <Landmark
                        class="text-gold-400 size-4 flex-none"
                        aria-hidden="true"
                    />
                    Situs resmi Pemerintah Kota Singkawang
                </p>
                <div class="hidden items-center gap-5 md:flex">
                    <a
                        v-if="phoneHref"
                        :href="phoneHref"
                        class="hover:text-gold-300 inline-flex items-center gap-1.5 hover:underline"
                    >
                        <Phone class="size-4" aria-hidden="true" />
                        <span class="tabular-nums">{{
                            site.contact.phone
                        }}</span>
                    </a>
                    <a
                        v-if="site.contact.email"
                        :href="`mailto:${site.contact.email}`"
                        class="hover:text-gold-300 inline-flex items-center gap-1.5 hover:underline"
                    >
                        <Mail class="size-4" aria-hidden="true" />
                        {{ site.contact.email }}
                    </a>
                </div>
            </div>
        </div>

        <div>
            <div
                class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-2.5 sm:px-6 lg:px-8 lg:py-3"
            >
                <SiteBrand :site="site" class="mr-auto" />

                <!-- Menu desktop -->
                <nav
                    ref="desktopNav"
                    aria-label="Menu utama"
                    class="hidden lg:block"
                >
                    <ul class="flex items-center gap-1">
                        <li
                            v-for="(link, index) in site.menus.header"
                            :key="`${index}-${link.label}`"
                            class="relative"
                            @focusout="onItemFocusOut($event, index)"
                        >
                            <template v-if="link.children.length">
                                <button
                                    type="button"
                                    :data-menu-trigger="index"
                                    :aria-expanded="openIndex === index"
                                    :aria-controls="`submenu-${index}`"
                                    class="text-ink hover:bg-brand-50 hover:text-brand-700 inline-flex min-h-11 items-center gap-1 rounded-xl px-4 text-[0.95rem] font-semibold whitespace-nowrap transition-colors"
                                    :class="
                                        containsCurrent(link)
                                            ? 'bg-brand-100 text-brand-800'
                                            : ''
                                    "
                                    @click="toggleDropdown(index)"
                                >
                                    {{ link.label }}
                                    <ChevronDown
                                        class="size-4 transition-transform duration-200"
                                        :class="
                                            openIndex === index
                                                ? 'rotate-180'
                                                : ''
                                        "
                                        aria-hidden="true"
                                    />
                                </button>

                                <div
                                    v-show="openIndex === index"
                                    :id="`submenu-${index}`"
                                    class="rounded-card bg-paper text-ink shadow-raised ring-line td-pop absolute top-full left-0 mt-2 w-72 p-2 ring-1"
                                >
                                    <ul>
                                        <li v-if="link.href">
                                            <SiteLink
                                                :href="link.href"
                                                :new-tab="link.open_in_new_tab"
                                                :current="isCurrent(link)"
                                                class="text-brand-900 hover:bg-brand-50 aria-[current=page]:bg-brand-50 block rounded-xl px-3 py-2.5 font-bold"
                                            >
                                                {{ link.label }}
                                            </SiteLink>
                                        </li>
                                        <li
                                            v-for="(
                                                child, childIndex
                                            ) in link.children"
                                            :key="`${childIndex}-${child.label}`"
                                        >
                                            <SiteLink
                                                v-if="child.href"
                                                :href="child.href"
                                                :new-tab="child.open_in_new_tab"
                                                :current="isCurrent(child)"
                                                class="text-ink hover:bg-brand-50 hover:text-brand-800 aria-[current=page]:bg-brand-50 aria-[current=page]:text-brand-800 block rounded-xl px-3 py-2.5 font-semibold"
                                            >
                                                {{ child.label }}
                                            </SiteLink>
                                            <span
                                                v-else
                                                class="text-ink-muted block px-3 pt-3 pb-1 text-sm font-bold"
                                            >
                                                {{ child.label }}
                                            </span>
                                            <ul
                                                v-if="child.children.length"
                                                class="border-line mb-1 ml-4 border-l pl-2"
                                            >
                                                <li
                                                    v-for="(
                                                        grandchild, grandIndex
                                                    ) in child.children"
                                                    :key="`${grandIndex}-${grandchild.label}`"
                                                >
                                                    <SiteLink
                                                        v-if="grandchild.href"
                                                        :href="grandchild.href"
                                                        :new-tab="
                                                            grandchild.open_in_new_tab
                                                        "
                                                        :current="
                                                            isCurrent(
                                                                grandchild,
                                                            )
                                                        "
                                                        class="text-ink hover:bg-brand-50 hover:text-brand-800 aria-[current=page]:text-brand-800 block rounded-xl px-3 py-2 text-[0.95rem] aria-[current=page]:font-semibold"
                                                    >
                                                        {{ grandchild.label }}
                                                    </SiteLink>
                                                </li>
                                            </ul>
                                        </li>
                                    </ul>
                                </div>
                            </template>

                            <SiteLink
                                v-else-if="link.href"
                                :href="link.href"
                                :new-tab="link.open_in_new_tab"
                                :current="isCurrent(link)"
                                class="text-ink hover:bg-brand-50 hover:text-brand-700 aria-[current=page]:bg-brand-100 aria-[current=page]:text-brand-800 inline-flex min-h-11 items-center rounded-xl px-4 text-[0.95rem] font-semibold whitespace-nowrap transition-colors"
                            >
                                {{ link.label }}
                            </SiteLink>
                        </li>
                    </ul>
                </nav>

                <FestivalToggle class="flex-none" />

                <a
                    :href="site.links.services"
                    class="bg-brand-700 hover:bg-brand-800 hidden h-11 flex-none items-center gap-2 rounded-xl px-5 font-bold whitespace-nowrap text-white shadow-sm transition-colors xl:inline-flex"
                >
                    Jelajahi layanan
                    <Compass class="size-4" aria-hidden="true" />
                </a>

                <button
                    ref="menuButton"
                    type="button"
                    class="bg-paper text-ink border-line hover:border-brand-700 inline-flex size-11 flex-none items-center justify-center rounded-xl border transition-colors lg:hidden"
                    :aria-expanded="mobileOpen"
                    aria-controls="menu-ponsel"
                    @click="mobileOpen = !mobileOpen"
                >
                    <X v-if="mobileOpen" class="size-6" aria-hidden="true" />
                    <Menu v-else class="size-6" aria-hidden="true" />
                    <span class="sr-only">Menu</span>
                </button>
            </div>

            <!-- Menu ponsel -->
            <div
                v-show="mobileOpen"
                id="menu-ponsel"
                class="border-line bg-paper max-h-[calc(100dvh-7rem)] overflow-y-auto border-t lg:hidden"
            >
                <nav
                    aria-label="Menu utama"
                    class="mx-auto max-w-7xl px-4 pt-4 pb-6 sm:px-6"
                >
                    <a
                        :href="site.links.services"
                        class="bg-brand-700 hover:bg-brand-800 flex h-12 w-full items-center justify-center gap-2 rounded-xl font-bold text-white transition-colors"
                    >
                        <Compass class="size-5" aria-hidden="true" />
                        Jelajahi layanan
                    </a>

                    <ul class="divide-line mt-3 divide-y">
                        <li
                            v-for="(link, index) in site.menus.header"
                            :key="`${index}-${link.label}`"
                        >
                            <details v-if="link.children.length" class="group">
                                <summary
                                    class="text-ink flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 py-2 text-base font-semibold [&::-webkit-details-marker]:hidden"
                                >
                                    {{ link.label }}
                                    <ChevronDown
                                        class="text-brand-600 size-5 flex-none transition-transform duration-200 group-open:rotate-180"
                                        aria-hidden="true"
                                    />
                                </summary>
                                <ul class="pb-3">
                                    <li v-if="link.href">
                                        <SiteLink
                                            :href="link.href"
                                            :new-tab="link.open_in_new_tab"
                                            :current="isCurrent(link)"
                                            class="text-brand-900 hover:bg-brand-50 aria-[current=page]:bg-brand-50 flex min-h-11 items-center rounded-xl px-3 font-semibold"
                                        >
                                            {{ link.label }}
                                        </SiteLink>
                                    </li>
                                    <li
                                        v-for="(
                                            child, childIndex
                                        ) in link.children"
                                        :key="`${childIndex}-${child.label}`"
                                    >
                                        <SiteLink
                                            v-if="child.href"
                                            :href="child.href"
                                            :new-tab="child.open_in_new_tab"
                                            :current="isCurrent(child)"
                                            class="text-ink hover:bg-brand-50 hover:text-brand-800 aria-[current=page]:bg-brand-50 aria-[current=page]:text-brand-800 flex min-h-11 items-center rounded-xl px-3 aria-[current=page]:font-semibold"
                                        >
                                            {{ child.label }}
                                        </SiteLink>
                                        <span
                                            v-else
                                            class="text-ink-muted block px-3 pt-3 pb-1 text-sm font-bold"
                                        >
                                            {{ child.label }}
                                        </span>
                                        <ul
                                            v-if="child.children.length"
                                            class="border-line ml-4 border-l pl-2"
                                        >
                                            <li
                                                v-for="(
                                                    grandchild, grandIndex
                                                ) in child.children"
                                                :key="`${grandIndex}-${grandchild.label}`"
                                            >
                                                <SiteLink
                                                    v-if="grandchild.href"
                                                    :href="grandchild.href"
                                                    :new-tab="
                                                        grandchild.open_in_new_tab
                                                    "
                                                    :current="
                                                        isCurrent(grandchild)
                                                    "
                                                    class="text-ink hover:bg-brand-50 hover:text-brand-800 aria-[current=page]:text-brand-800 flex min-h-11 items-center rounded-xl px-3 text-[0.95rem] aria-[current=page]:font-semibold"
                                                >
                                                    {{ grandchild.label }}
                                                </SiteLink>
                                            </li>
                                        </ul>
                                    </li>
                                </ul>
                            </details>

                            <SiteLink
                                v-else-if="link.href"
                                :href="link.href"
                                :new-tab="link.open_in_new_tab"
                                :current="isCurrent(link)"
                                class="text-ink aria-[current=page]:text-brand-700 flex min-h-12 items-center py-2 text-base font-semibold"
                            >
                                {{ link.label }}
                            </SiteLink>
                        </li>
                    </ul>

                    <div
                        class="border-line text-ink mt-3 grid gap-1 border-t pt-4 text-[0.95rem]"
                    >
                        <a
                            v-if="phoneHref"
                            :href="phoneHref"
                            class="hover:text-brand-700 flex min-h-11 items-center gap-3"
                        >
                            <Phone
                                class="text-brand-600 size-5"
                                aria-hidden="true"
                            />
                            <span class="tabular-nums">{{
                                site.contact.phone
                            }}</span>
                        </a>
                        <a
                            v-if="site.contact.email"
                            :href="`mailto:${site.contact.email}`"
                            class="hover:text-brand-700 flex min-h-11 items-center gap-3 break-all"
                        >
                            <Mail
                                class="text-brand-600 size-5 flex-none"
                                aria-hidden="true"
                            />
                            {{ site.contact.email }}
                        </a>
                        <SiteLink
                            v-if="site.contact.complaint_url"
                            :href="site.contact.complaint_url"
                            new-tab
                            class="text-brand-800 flex min-h-11 items-center gap-3 font-semibold hover:underline"
                        >
                            <Megaphone
                                class="text-brand-600 size-5"
                                aria-hidden="true"
                            />
                            Sampaikan pengaduan
                        </SiteLink>
                    </div>
                </nav>
            </div>
        </div>
    </header>
</template>
