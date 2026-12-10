<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\HeroBannerBlock).
-->
<script setup lang="ts">
import { ArrowRight, Search } from '@lucide/vue';
import { useId } from 'vue';
import type { BlockDataMap, HeroBannerProps } from '@/types/blocks';
import OrnamentKisi from '../Partials/OrnamentKisi.vue';
import OrnamentLampion from '../Partials/OrnamentLampion.vue';
import OrnamentOmbak from '../Partials/OrnamentOmbak.vue';

defineProps<
    HeroBannerProps & {
        data: BlockDataMap['HeroBanner'];
    }
>();

const headingId = useId();
const searchId = useId();
</script>

<template>
    <section
        class="relative isolate overflow-hidden"
        :class="
            variant === 'muted'
                ? 'border-line bg-mist text-ink border-b'
                : 'bg-brand-900 text-white'
        "
        :aria-labelledby="headingId"
    >
        <!-- Foto latar (varian utama) dengan lapisan gelap agar teks putih tetap kontras. -->
        <template v-if="variant !== 'muted' && data?.image_url">
            <img
                :src="data.image_url"
                :alt="image_alt ?? ''"
                fetchpriority="high"
                decoding="async"
                class="absolute inset-0 -z-20 size-full object-cover"
            />
            <div
                class="from-brand-950/95 via-brand-950/75 to-brand-950/35 lg:from-brand-950/92 lg:via-brand-950/78 lg:to-brand-950/10 absolute inset-0 -z-10 bg-linear-to-t lg:bg-linear-to-r"
                aria-hidden="true"
            />
        </template>

        <div
            v-if="variant !== 'muted' && !data?.image_url"
            class="pointer-events-none absolute inset-0 -z-10 text-white/[0.05]"
        >
            <OrnamentKisi id="sk-kisi-hero" />
        </div>

        <!-- Lampion Cap Go Meh: dekoratif, berayun pelan, hanya di layar lebar. -->
        <div
            class="pointer-events-none absolute inset-y-0 right-4 hidden w-72 md:block lg:right-16"
            aria-hidden="true"
        >
            <OrnamentLampion
                swing
                class="absolute top-0 right-0 w-12 lg:w-14"
            />
            <OrnamentLampion
                swing
                class="absolute top-0 right-24 w-9 opacity-90 [animation-delay:-2s] lg:right-28 lg:w-10"
            />
        </div>

        <div
            class="mx-auto flex max-w-7xl px-4 sm:px-6 lg:px-8"
            :class="
                variant !== 'muted' && data?.image_url
                    ? 'min-h-[26rem] items-end pt-16 pb-16 sm:min-h-[30rem] sm:pb-24 lg:min-h-[34rem] lg:items-center lg:py-24'
                    : 'pt-14 pb-20 sm:pt-20 sm:pb-28 lg:py-24'
            "
        >
            <div class="w-full max-w-3xl">
                <h1
                    :id="headingId"
                    class="sk-lift text-[2rem] leading-[1.12] font-extrabold tracking-tight sm:text-5xl lg:text-[3.5rem]"
                    :class="variant === 'muted' ? 'text-brand-950' : ''"
                >
                    {{ heading }}
                </h1>
                <p
                    v-if="subheading"
                    class="sk-rise mt-5 max-w-2xl text-lg leading-relaxed [--sk-delay:120ms] sm:text-xl"
                    :class="
                        variant === 'muted'
                            ? 'text-ink-muted'
                            : 'text-brand-100'
                    "
                >
                    {{ subheading }}
                </p>

                <form
                    v-if="show_search && data?.search_url"
                    :action="data.search_url"
                    method="get"
                    role="search"
                    aria-label="Pencarian layanan di banner"
                    class="sk-rise sm:bg-canvas sm:shadow-raised mt-8 flex max-w-xl flex-col gap-2 [--sk-delay:220ms] sm:flex-row sm:rounded-full sm:p-1.5"
                >
                    <label :for="searchId" class="sr-only">Cari layanan</label>
                    <div class="relative flex-1">
                        <Search
                            class="text-ink-muted pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2"
                            aria-hidden="true"
                        />
                        <input
                            :id="searchId"
                            type="search"
                            name="q"
                            maxlength="100"
                            autocomplete="off"
                            placeholder="Cari layanan, mis. surat keterangan"
                            class="bg-canvas text-ink shadow-raised placeholder:text-ink-muted h-12 w-full rounded-full pr-4 pl-12 text-base sm:shadow-none"
                        />
                    </div>
                    <button
                        type="submit"
                        class="h-12 flex-none rounded-full px-7 font-bold transition-colors"
                        :class="
                            variant === 'muted'
                                ? 'bg-brand-700 hover:bg-brand-800 text-white'
                                : 'bg-gold-400 text-brand-950 hover:bg-gold-300'
                        "
                    >
                        Cari
                    </button>
                </form>

                <a
                    v-if="cta_label && cta_url"
                    :href="cta_url"
                    class="sk-rise group inline-flex items-center gap-2 font-bold transition-colors [--sk-delay:300ms]"
                    :class="
                        show_search && data?.search_url
                            ? [
                                  'mt-5 min-h-11 underline decoration-2 underline-offset-[0.3em]',
                                  variant === 'muted'
                                      ? 'text-brand-700 decoration-brand-300 hover:text-brand-900'
                                      : 'decoration-gold-400 hover:text-gold-200 text-white',
                              ]
                            : [
                                  'shadow-raised mt-8 h-12 rounded-full px-6',
                                  variant === 'muted'
                                      ? 'bg-brand-700 hover:bg-brand-800 text-white'
                                      : 'bg-gold-400 text-brand-950 hover:bg-gold-300',
                              ]
                    "
                >
                    {{ cta_label }}
                    <ArrowRight
                        class="ease-out-expo size-5 transition-transform duration-300 group-hover:translate-x-1"
                        aria-hidden="true"
                    />
                </a>
            </div>
        </div>

        <OrnamentOmbak
            class="text-canvas pointer-events-none absolute inset-x-0 -bottom-px"
        />
    </section>
</template>
