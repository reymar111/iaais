<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
</script>

<template>
    <AcademicLayout>
        <Head title="Appearance settings" />

        <SettingsLayout>
            <div class="space-y-6">
                <div>
                    <h2 class="text-xl font-semibold">Appearance settings</h2>
                    <p class="text-sm text-muted-foreground">Update your account's appearance settings</p>
                </div>
                <AppearanceTabs />
            </div>
        </SettingsLayout>
    </AcademicLayout>
</template>
