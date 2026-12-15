<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props dan logikanya adalah kontrak tema.
-->
<script setup lang="ts">
import { Clock, ExternalLink, Mail, MapPin, Megaphone } from '@lucide/vue';
import { computed } from 'vue';
import type { SiteContext } from '@/types/site';
import SiteBrand from './SiteBrand.vue';
import MenuTreeList from '@/Core/MenuTreeList.vue';
import SiteLink from './SiteLink.vue';
import ContactPhone from '@/Core/ContactPhone.vue';
import { hasContactPhone } from '@/Core/contact';

const props = defineProps<{
    site: SiteContext;
}>();

const socialLabels = {
    facebook: 'Facebook',
    instagram: 'Instagram',
    youtube: 'YouTube',
} as const;

const socialLinks = computed(() =>
    (Object.keys(socialLabels) as (keyof typeof socialLabels)[])
        .filter((key) => props.site.social[key])
        .map((key) => ({
            label: socialLabels[key],
            href: props.site.social[key] as string,
        })),
);

const hasContact = computed(
    () =>
        !!(
            props.site.contact.phone ||
            props.site.contact.email ||
            props.site.contact.hours
        ),
);

const year = new Date().getFullYear();
const hasPhone = computed(() => hasContactPhone(props.site.contact));
</script>

<template>
    <footer
        id="kontak"
        class="bg-mist text-brand-950 border-line border-t pb-20"
    >
        <div
            class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-2 lg:grid-cols-12 lg:gap-12 lg:px-8 lg:py-16"
        >
            <div class="lg:col-span-5">
                <SiteBrand :site="site" size="lg" />
                <p
                    v-if="site.description"
                    class="text-ink-muted mt-5 max-w-md leading-relaxed"
                >
                    {{ site.description }}
                </p>
                <p
                    v-if="site.contact.address"
                    class="mt-5 flex max-w-md gap-3 leading-relaxed"
                >
                    <MapPin
                        class="text-brand-700 mt-0.5 size-5 flex-none"
                        aria-hidden="true"
                    />
                    <span>{{ site.contact.address }}</span>
                </p>
            </div>

            <div class="lg:col-span-3">
                <h2
                    v-if="hasContact"
                    class="text-brand-950 text-base font-bold"
                >
                    Hubungi kami
                </h2>
                <ul v-if="hasContact" class="mt-4 mb-8 grid gap-1">
                    <li v-if="hasPhone">
                        <ContactPhone
                            :contact="site.contact"
                            icon-class="text-brand-700 size-5"
                            class="hover:text-brand-700 flex min-h-11 items-center gap-3 hover:underline"
                        />
                    </li>
                    <li v-if="site.contact.email">
                        <a
                            :href="`mailto:${site.contact.email}`"
                            class="hover:text-brand-700 flex min-h-11 items-center gap-3 break-all hover:underline"
                        >
                            <Mail
                                class="text-brand-700 size-5 flex-none"
                                aria-hidden="true"
                            />
                            {{ site.contact.email }}
                        </a>
                    </li>
                    <li
                        v-if="site.contact.hours"
                        class="flex min-h-11 items-center gap-3"
                    >
                        <Clock
                            class="text-brand-700 size-5 flex-none"
                            aria-hidden="true"
                        />
                        <span>
                            <span class="sr-only">Jam layanan: </span>
                            {{ site.contact.hours }}
                        </span>
                    </li>
                </ul>

                <template v-if="site.menus.footer.length">
                    <h2 class="text-brand-950 text-base font-bold">Tautan</h2>
                    <MenuTreeList :links="site.menus.footer">
                        <template #link="{ link }">
                            <SiteLink
                                v-if="link.href"
                                :href="link.href"
                                :new-tab="link.open_in_new_tab"
                                class="hover:text-brand-700 inline-flex min-h-10 items-center hover:underline"
                            >
                                {{ link.label }}
                            </SiteLink>
                            <!-- Pengelompok tanpa tujuan: judul kelompok, bukan tautan. -->
                            <span
                                v-else
                                class="inline-flex min-h-10 items-center font-semibold"
                            >
                                {{ link.label }}
                            </span>
                        </template>
                    </MenuTreeList>
                </template>
            </div>

            <div class="md:col-span-2 lg:col-span-4">
                <div
                    v-if="site.contact.complaint_url"
                    class="rounded-card bg-paper ring-line p-6 ring-1 shadow-card"
                >
                    <Megaphone
                        class="bg-brand-50 text-brand-700 ring-brand-100 box-content size-7 rounded-2xl p-2.5 ring-1"
                        aria-hidden="true"
                    />
                    <h2 class="text-brand-950 mt-4 text-lg font-bold">
                        Punya keluhan atau saran?
                    </h2>
                    <p class="text-ink-muted mt-2 leading-relaxed">
                        Sampaikan pengaduan atau saran tentang pelayanan kami
                        melalui kanal pengaduan resmi.
                    </p>
                    <SiteLink
                        :href="site.contact.complaint_url"
                        new-tab
                        class="bg-brand-700 hover:bg-brand-800 mt-5 inline-flex h-11 items-center gap-2 rounded-xl px-5 font-bold text-white transition-colors"
                    >
                        Sampaikan pengaduan
                        <ExternalLink class="size-4" aria-hidden="true" />
                    </SiteLink>
                </div>

                <template v-if="socialLinks.length">
                    <h2 class="text-brand-950 mt-8 text-base font-bold">
                        Media sosial
                    </h2>
                    <ul class="mt-3 flex flex-wrap gap-2">
                        <li v-for="social in socialLinks" :key="social.label">
                            <SiteLink
                                :href="social.href"
                                new-tab
                                class="bg-paper text-brand-800 ring-line hover:ring-brand-700 inline-flex min-h-11 items-center gap-2 rounded-xl px-4 font-semibold ring-1 transition-colors"
                            >
                                {{ social.label }}
                            </SiteLink>
                        </li>
                    </ul>
                </template>
            </div>
        </div>

        <div class="border-line border-t">
            <div
                class="text-ink-muted mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-sm sm:flex-row sm:justify-between sm:px-6 lg:px-8"
            >
                <p class="flex items-center gap-2">
                    <span class="flex items-center gap-1" aria-hidden="true">
                        <span class="bg-brand-700 size-2.5 rounded-full" />
                        <span class="bg-gold-600 size-2.5 rounded-full" />
                        <span class="bg-zamrud-700 size-2.5 rounded-full" />
                    </span>
                    © {{ year }} {{ site.name }}
                </p>
                <p>
                    Pemerintah Kota Singkawang · Tionghoa, Dayak, Melayu
                    <span v-if="site.version" class="whitespace-nowrap"
                        ><span aria-hidden="true"> · </span>moso v{{
                            site.version
                        }}</span
                    >
                </p>
            </div>
        </div>
    </footer>
</template>
