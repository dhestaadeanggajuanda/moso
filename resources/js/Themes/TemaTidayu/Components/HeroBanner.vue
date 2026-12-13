<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\HeroBannerBlock).
-->
<script setup lang="ts">
import { ArrowRight, Search } from '@lucide/vue';
import { computed, useId } from 'vue';
import type { BlockDataMap, HeroBannerProps } from '@/types/blocks';
import HeroDekor from '../Partials/HeroDekor.vue';
import HeroTidayu from '../Partials/HeroTidayu.vue';
import Ornamen from '../Partials/Ornamen.vue';

const props = defineProps<
    HeroBannerProps & {
        data: BlockDataMap['HeroBanner'];
    }
>();

/** Dengan foto: teks putih di atas lapisan hitam ulin. Tanpa foto: bidang gading dengan komposisi Tidayu (malam di Mode Malam Festival). */
const onPhoto = computed(
    () => props.variant !== 'muted' && !!props.data?.image_url,
);
const sky = computed(() => props.variant !== 'muted' && !onPhoto.value);

const headingId = useId();
const searchId = useId();
</script>

<template>
    <section
        class="td-surface relative isolate overflow-hidden"
        :class="
            variant === 'muted'
                ? 'border-line bg-mist text-ink border-b'
                : onPhoto
                  ? 'bg-malam text-white'
                  : 'border-line bg-canvas text-ink malam:bg-malam malam:text-canvas malam:border-gold-600/30 border-b'
        "
        :aria-labelledby="headingId"
    >
        <HeroDekor v-if="sky" />

        <!-- Foto latar dengan lapisan hitam ulin agar teks putih tetap kontras. -->
        <template v-if="onPhoto">
            <img
                :src="data?.image_url ?? undefined"
                :alt="image_alt ?? ''"
                fetchpriority="high"
                decoding="async"
                class="absolute inset-0 -z-20 size-full object-cover"
            />
            <div
                class="from-brand-950/95 via-brand-950/75 to-brand-950/35 lg:from-brand-950/92 lg:via-brand-950/70 lg:to-brand-950/10 absolute inset-0 -z-10 bg-linear-to-t lg:bg-linear-to-r"
                aria-hidden="true"
            />
        </template>

        <div
            class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"
            :class="
                onPhoto
                    ? 'flex min-h-[26rem] items-end pt-16 pb-14 sm:min-h-[30rem] sm:pb-16 lg:min-h-[34rem] lg:items-center lg:py-24'
                    : sky
                      ? 'py-12 pb-16 sm:py-16 sm:pb-20 lg:py-20 lg:pb-24'
                      : 'py-14 sm:py-20 lg:py-24'
            "
        >
            <div
                :class="
                    sky
                        ? 'grid items-center gap-10 lg:grid-cols-12 lg:gap-12'
                        : 'w-full'
                "
            >
                <div
                    :class="sky ? 'min-w-0 lg:col-span-7' : 'w-full max-w-3xl'"
                >
                    <h1
                        :id="headingId"
                        class="td-lift text-[2rem] leading-[1.12] font-bold tracking-tight sm:text-5xl lg:text-[3.5rem]"
                        :class="
                            variant === 'muted'
                                ? 'text-brand-950'
                                : sky
                                  ? 'text-brand-950 malam:text-canvas'
                                  : ''
                        "
                    >
                        {{ heading }}
                    </h1>
                    <p
                        v-if="subheading"
                        class="td-rise mt-5 max-w-2xl text-lg leading-relaxed sm:text-xl"
                        :class="
                            onPhoto
                                ? 'text-canvas'
                                : 'text-ink-muted malam:text-canvas'
                        "
                    >
                        {{ subheading }}
                    </p>

                    <form
                        v-if="show_search && data?.search_url"
                        :action="data.search_url"
                        method="get"
                        role="search"
                        class="td-rise sm:bg-paper sm:shadow-raised sm:ring-line mt-8 flex max-w-xl flex-col gap-2 sm:flex-row sm:rounded-2xl sm:p-1.5 sm:ring-1"
                        style="--td-delay: 120ms"
                    >
                        <label :for="searchId" class="sr-only"
                            >Cari layanan</label
                        >
                        <div class="relative flex-1">
                            <Search
                                class="text-brand-700 pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2"
                                aria-hidden="true"
                            />
                            <input
                                :id="searchId"
                                type="search"
                                name="q"
                                maxlength="100"
                                autocomplete="off"
                                placeholder="Cari layanan, mis. surat keterangan"
                                class="bg-paper text-ink shadow-raised placeholder:text-ink-muted h-12 w-full rounded-xl pr-4 pl-12 text-base sm:shadow-none"
                            />
                        </div>
                        <button
                            type="submit"
                            class="bg-brand-700 hover:bg-brand-800 h-12 flex-none cursor-pointer rounded-xl px-7 font-bold text-white transition-colors"
                        >
                            Cari
                        </button>
                    </form>

                    <a
                        v-if="cta_label && cta_url"
                        :href="cta_url"
                        class="group td-rise inline-flex items-center gap-2 font-bold transition-colors"
                        style="--td-delay: 200ms"
                        :class="
                            show_search && data?.search_url
                                ? [
                                      'mt-5 min-h-11 underline decoration-2 underline-offset-[0.3em]',
                                      onPhoto
                                          ? 'decoration-gold-400 hover:text-gold-200 text-white'
                                          : 'text-brand-700 decoration-gold-600 hover:text-brand-900 malam:text-gold-300 malam:hover:text-gold-200',
                                  ]
                                : 'shadow-raised bg-brand-700 hover:bg-brand-800 mt-8 h-12 rounded-xl px-6 text-white'
                        "
                    >
                        {{ cta_label }}
                        <ArrowRight
                            class="ease-out-expo size-5 transition-transform duration-300 group-hover:translate-x-1"
                            aria-hidden="true"
                        />
                    </a>
                </div>

                <div
                    v-if="sky"
                    class="td-rise mx-auto w-full max-w-lg min-w-0 lg:col-span-5 lg:max-w-none"
                    style="--td-delay: 160ms"
                >
                    <HeroTidayu />
                </div>
            </div>
        </div>

        <Ornamen
            v-if="onPhoto || sky"
            variant="manik"
            class="text-gold-400/70 pointer-events-none absolute inset-x-0 bottom-2"
        />
    </section>
</template>
