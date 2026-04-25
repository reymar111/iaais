<script setup lang="ts">
import { ref, computed } from 'vue';
import { Upload, FileText, X, AlertCircle } from 'lucide-vue-next';

const props = withDefaults(defineProps<{
    modelValue: File | null;
    progress?: number | null;
    error?: string;
}>(), {
    progress: null,
    error: '',
});

const emit = defineEmits<{
    'update:modelValue': [file: File | null];
}>();

const isDragging = ref(false);
const localError  = ref('');
const fileInput   = ref<HTMLInputElement | null>(null);

const ALLOWED_TYPES = [
    // Documents
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'text/plain',
    'text/csv',
    // Images
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/webp',
    'image/svg+xml',
    'image/bmp',
    // Video
    'video/mp4',
    'video/x-msvideo',
    'video/quicktime',
    'video/x-matroska',
    'video/webm',
];
const MAX_BYTES = 50 * 1024 * 1024; // 50 MB

function formatSize(bytes: number): string {
    if (bytes >= 1024 * 1024) return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    if (bytes >= 1024)         return `${(bytes / 1024).toFixed(1)} KB`;
    return `${bytes} B`;
}

function validateAndEmit(file: File) {
    localError.value = '';
    if (!ALLOWED_TYPES.includes(file.type)) {
        localError.value = 'Invalid file type. Allowed: PDF, Word, PowerPoint, Excel, images, video, text/CSV.';
        return;
    }
    if (file.size > MAX_BYTES) {
        localError.value = 'File is too large. Maximum size is 50 MB.';
        return;
    }
    emit('update:modelValue', file);
}

function onDragOver(e: DragEvent) {
    e.preventDefault();
    isDragging.value = true;
}

function onDragLeave() {
    isDragging.value = false;
}

function onDrop(e: DragEvent) {
    e.preventDefault();
    isDragging.value = false;
    const file = e.dataTransfer?.files?.[0];
    if (file) validateAndEmit(file);
}

function onFileInput(e: Event) {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0];
    if (file) validateAndEmit(file);
    input.value = '';
}

function openPicker() {
    fileInput.value?.click();
}

function clearFile() {
    localError.value = '';
    emit('update:modelValue', null);
}

const displayError = computed(() => localError.value || props.error);
const uploading    = computed(() => props.progress !== null && props.progress !== undefined);
</script>

<template>
    <div class="flex flex-col gap-2">
        <!-- Dropzone (no file selected) -->
        <div
            v-if="!modelValue"
            :class="[
                'flex flex-col items-center justify-center gap-3 rounded-lg border-2 border-dashed px-6 py-10 text-center transition-colors cursor-pointer select-none',
                isDragging
                    ? 'border-primary bg-primary/5'
                    : displayError
                        ? 'border-destructive bg-destructive/5'
                        : 'border-input hover:border-primary/50 hover:bg-muted/40',
            ]"
            @dragover="onDragOver"
            @dragleave="onDragLeave"
            @drop="onDrop"
            @click="openPicker"
        >
            <input
                ref="fileInput"
                type="file"
                class="sr-only"
                accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.csv,.jpg,.jpeg,.png,.gif,.webp,.svg,.bmp,.mp4,.avi,.mov,.mkv,.webm"
                @change="onFileInput"
            />
            <Upload class="size-8 text-muted-foreground" />
            <div>
                <p class="text-sm font-medium">
                    Drop your file here, or
                    <span class="text-primary">click to browse</span>
                </p>
                <p class="mt-1 text-xs text-muted-foreground">PDF, Word, PowerPoint, Excel, images, video · Max 50 MB</p>
            </div>
        </div>

        <!-- Selected file card -->
        <div
            v-else
            class="flex items-center gap-3 rounded-lg border bg-muted/30 px-4 py-3"
        >
            <FileText class="size-8 shrink-0 text-muted-foreground" />
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium">{{ modelValue.name }}</p>
                <p class="text-xs text-muted-foreground">{{ formatSize(modelValue.size) }}</p>

                <!-- Upload progress bar -->
                <div v-if="uploading" class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-muted">
                    <div
                        class="h-full rounded-full bg-primary transition-all duration-200"
                        :style="{ width: `${progress ?? 0}%` }"
                    />
                </div>
            </div>

            <!-- Clear button (hidden while uploading) -->
            <button
                v-if="!uploading"
                type="button"
                class="shrink-0 rounded-md p-1 text-muted-foreground hover:bg-muted hover:text-foreground transition-colors"
                @click.stop="clearFile"
            >
                <X class="size-4" />
            </button>
        </div>

        <!-- Validation / server error -->
        <p v-if="displayError" class="flex items-center gap-1 text-xs text-destructive">
            <AlertCircle class="size-3.5 shrink-0" />
            {{ displayError }}
        </p>
    </div>
</template>
