<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';

const props = defineProps<{
    status: string;
    label: string;
    color: string;
}>();

// Full Tailwind class strings — required so Tailwind does not purge unused classes
const colorClasses: Record<string, string> = {
    gray:    'bg-gray-100 text-gray-700 border-gray-200',
    blue:    'bg-blue-100 text-blue-700 border-blue-200',
    orange:  'bg-orange-100 text-orange-700 border-orange-200',
    green:   'bg-green-100 text-green-700 border-green-200',
    purple:  'bg-purple-100 text-purple-700 border-purple-200',
    red:     'bg-red-100 text-red-700 border-red-200',
    emerald: 'bg-emerald-100 text-emerald-700 border-emerald-200',
};

const classes = computed(() => colorClasses[props.color] ?? colorClasses.gray);
</script>

<template>
    <Badge variant="secondary" :class="classes">
        {{ label }}
    </Badge>
</template>
