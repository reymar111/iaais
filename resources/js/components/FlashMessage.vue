<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import { toast } from 'vue-sonner';

const page = usePage();

watch(
    () => (page.props.flash as { success: string | null; error: string | null }).success,
    (msg) => { if (msg) toast.success(msg); },
);

watch(
    () => (page.props.flash as { success: string | null; error: string | null }).error,
    (msg) => { if (msg) toast.error(msg); },
);
</script>

<template />
