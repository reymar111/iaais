<script setup lang="ts">
import { Toaster as Sonner } from 'vue-sonner';
</script>

<template>
    <Sonner
        rich-colors
        position="top-right"
        :toast-options="{ duration: 4000 }"
    />
</template>
