<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

const page = usePage();

defineProps<{
    canResetPassword?: boolean;
    status?: string;
}>();
</script>

<template>
    <Head title="IAAIS — Login" />

    <div class="relative grid min-h-screen flex-col items-center justify-center lg:max-w-none lg:grid-cols-2 lg:px-0">
        <!-- Left panel: Institution branding -->
        <div class="relative hidden h-full flex-col bg-zinc-900 p-10 text-white lg:flex">
            <div class="absolute inset-0 bg-linear-to-br from-zinc-900 via-zinc-800 to-zinc-900" />

            <!-- Logo + name -->
            <div class="relative z-20 flex items-center gap-3">
                <div class="flex size-10 items-center justify-center rounded-lg bg-white/10">
                    <svg viewBox="0 0 24 24" class="size-6 fill-white" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                    </svg>
                </div>
                <span class="text-base font-semibold tracking-tight">IAAIS</span>
            </div>

            <!-- Center content -->
            <div class="relative z-20 mt-auto">
                <div class="mb-6 space-y-1">
                    <p class="text-xs font-medium uppercase tracking-widest text-white/50">Republic of the Philippines</p>
                    <h2 class="text-2xl font-bold leading-tight tracking-tight">
                        Saint Louis College<br />of Bulanao
                    </h2>
                    <p class="text-sm text-white/60">Bulanao, Tabuk City, Kalinga</p>
                </div>

                <div class="border-t border-white/20 pt-6">
                    <p class="text-sm font-medium text-white/80">IAAIS</p>
                    <p class="mt-1 text-xs text-white/50 leading-relaxed">
                        Integrated Academic Affairs<br />Information System
                    </p>
                </div>

                <p class="mt-8 text-xs text-white/30 leading-relaxed">
                    A document management system for the<br />
                    Dean of Academic Affairs Office — streamlining<br />
                    document submission, review, and approval.
                </p>
            </div>
        </div>

        <!-- Right panel: Login form -->
        <div class="flex min-h-screen items-center justify-center px-6 py-12 lg:min-h-0 lg:px-8">
            <div class="w-full max-w-sm space-y-6">
                <!-- Mobile header (shown only on small screens) -->
                <div class="flex flex-col items-center space-y-2 text-center lg:hidden">
                    <div class="flex size-12 items-center justify-center rounded-xl bg-zinc-900">
                        <svg viewBox="0 0 24 24" class="size-6" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                        </svg>
                    </div>
                    <h1 class="text-xl font-bold tracking-tight">Saint Louis College of Bulanao</h1>
                    <p class="text-sm text-muted-foreground">IAAIS — Integrated Academic Affairs Information System</p>
                </div>

                <!-- Login card -->
                <div class="space-y-2">
                    <h2 class="text-2xl font-semibold tracking-tight">Sign in</h2>
                    <p class="text-sm text-muted-foreground">Enter your credentials to access the system</p>
                </div>

                <div
                    v-if="status"
                    class="rounded-md bg-green-50 px-4 py-3 text-sm font-medium text-green-700 dark:bg-green-900/20 dark:text-green-400"
                >
                    {{ status }}
                </div>

                <Form
                    :action="store()"
                    :reset-on-success="['password']"
                    v-slot="{ errors, processing }"
                    class="flex flex-col gap-5"
                >
                    <div class="grid gap-2">
                        <Label for="email">Email address</Label>
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            required
                            autofocus
                            autocomplete="email"
                            placeholder="email@slcb.edu.ph"
                        />
                        <InputError :message="errors.email" />
                    </div>

                    <div class="grid gap-2">
                        <div class="flex items-center justify-between">
                            <Label for="password">Password</Label>
                            <!-- <a
                                v-if="canResetPassword"
                                :href="request()"
                                class="text-xs text-muted-foreground underline-offset-4 hover:underline"
                            >
                                Forgot password?
                            </a> -->
                        </div>
                        <Input
                            id="password"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                        />
                        <InputError :message="errors.password" />
                    </div>

                    <Label for="remember" class="flex items-center gap-2 text-sm font-normal">
                        <Checkbox id="remember" name="remember" />
                        Remember me for 30 days
                    </Label>

                    <Button type="submit" class="w-full" :disabled="processing">
                        <Spinner v-if="processing" class="mr-2" />
                        Sign in
                    </Button>
                </Form>

                <p class="text-center text-xs text-muted-foreground">
                    For account issues, contact your system administrator.
                </p>
            </div>
        </div>
    </div>
</template>
