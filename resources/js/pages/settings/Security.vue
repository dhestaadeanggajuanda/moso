<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ShieldAlert } from '@lucide/vue';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/security';
import type { Props as ManagePasskeysProps } from '@/components/ManagePasskeys.vue';
import ManagePasskeys from '@/components/ManagePasskeys.vue';
import type { Props as ManageTwoFactorProps } from '@/components/ManageTwoFactor.vue';
import ManageTwoFactor from '@/components/ManageTwoFactor.vue';

// oxfmt-ignore
type Props = {
    passwordRules: string;
    /** Peran pengguna wajib 2FA dan belum mengaktifkannya: panel admin terkunci. */
    twoFactorRequired?: boolean;
    twoFactorRoles?: string[];
} & ManagePasskeysProps &
    ManageTwoFactorProps;

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Security settings',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Security settings" />

    <h1 class="sr-only">Security settings</h1>

    <Alert
        v-if="twoFactorRequired"
        role="alert"
        class="border-amber-500/60 bg-amber-50 text-amber-950 dark:bg-amber-950/30 dark:text-amber-100"
    >
        <ShieldAlert aria-hidden="true" />
        <AlertTitle>
            Aktifkan autentikasi dua langkah (2FA) untuk membuka panel admin
        </AlertTitle>
        <AlertDescription class="text-amber-950 dark:text-amber-100">
            <p>
                Akun dengan peran
                {{ (twoFactorRoles ?? []).join(' atau ') }} wajib memakai 2FA
                sebelum boleh memakai panel admin. Itu sebabnya setiap menu
                admin membawa Anda kembali ke halaman ini.
                <strong>
                    Mengganti kata sandi tidak diperlukan dan tidak membuka
                    panel.
                </strong>
            </p>
            <ol class="mt-2 list-decimal space-y-1 pl-5">
                <li>
                    Pasang aplikasi autentikator di ponsel (Google
                    Authenticator, Microsoft Authenticator, atau Authy).
                </li>
                <li>
                    Di bagian "Two-factor authentication" di bawah, klik
                    <strong>Enable 2FA</strong>, lalu pindai kode QR.
                </li>
                <li>
                    Masukkan kode 6 digit dari aplikasi untuk menyelesaikan, dan
                    simpan kode pemulihan di tempat aman.
                </li>
            </ol>
        </AlertDescription>
    </Alert>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Update password"
            description="Ensure your account is using a long, random password to stay secure"
        />

        <Form
            v-bind="SecurityController.update.form()"
            :options="{
                preserveScroll: true,
            }"
            reset-on-success
            :reset-on-error="[
                'password',
                'password_confirmation',
                'current_password',
            ]"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="current_password">Current password</Label>
                <PasswordInput
                    id="current_password"
                    name="current_password"
                    class="mt-1 block w-full"
                    autocomplete="current-password"
                    placeholder="Current password"
                />
                <InputError :message="errors.current_password" />
            </div>

            <div class="grid gap-2">
                <Label for="password">New password</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    class="mt-1 block w-full"
                    autocomplete="new-password"
                    placeholder="New password"
                    :passwordrules="props.passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Confirm password</Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    class="mt-1 block w-full"
                    autocomplete="new-password"
                    placeholder="Confirm password"
                    :passwordrules="props.passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <div class="flex items-center gap-4">
                <Button
                    :disabled="processing"
                    data-test="update-password-button"
                >
                    Save
                </Button>
            </div>
        </Form>
    </div>

    <ManageTwoFactor
        :canManageTwoFactor="canManageTwoFactor"
        :requiresConfirmation="requiresConfirmation"
        :twoFactorEnabled="twoFactorEnabled"
    />

    <ManagePasskeys
        :canManagePasskeys="canManagePasskeys"
        :passkeys="passkeys"
    />
</template>
