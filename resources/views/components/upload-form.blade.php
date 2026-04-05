@props(['name', 'label' => 'Upload File', 'accept' => '.csv,.xlsx'])

<div x-data="{ 
    files: null,
    isDragging: false,
    handleDrop(e) {
        this.isDragging = false;
        this.files = e.dataTransfer.files;
        this.updateInput();
    },
    handleFileSelect(e) {
        this.files = e.target.files;
    },
    updateInput() {
        // Manually update the hidden file input
        const dataTransfer = new DataTransfer();
        Array.from(this.files).forEach(file => dataTransfer.items.add(file));
        this.$refs.fileInput.files = dataTransfer.files;
    },
    formatSize(bytes) {
        if(bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
}" class="w-full">
    
    <label class="block text-sm font-medium text-slate-700 mb-2">{{ $label }}</label>
    
    <div 
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop.prevent="handleDrop($event)"
        :class="{'border-blue-500 bg-blue-50': isDragging, 'border-slate-300 hover:border-blue-400': !isDragging}"
        class="relative border-2 border-dashed rounded-xl p-8 text-center transition-all duration-200 ease-in-out cursor-pointer group"
        @click="$refs.fileInput.click()"
    >
        <input 
            type="file" 
            name="{{ $name }}" 
            x-ref="fileInput"
            class="hidden" 
            accept="{{ $accept }}"
            @change="handleFileSelect($event)"
            required
        >

        <!-- Empty State -->
        <div x-show="!files || files.length === 0" class="space-y-4">
            <div class="w-16 h-16 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center mx-auto group-hover:scale-110 transition-transform duration-300">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-slate-700">
                    <span class="text-blue-600">Click to upload</span> or drag and drop
                </p>
                <p class="text-xs text-slate-400 mt-1">Supported formats: CSV, XLSX (Max 10MB)</p>
            </div>
        </div>

        <!-- File Selected State -->
        <div x-show="files && files.length > 0" class="hidden" :class="{'!block': files && files.length > 0}">
            <div class="bg-white p-4 rounded-lg shadow-sm border border-slate-200 flex items-center gap-4 text-left">
                <div class="w-10 h-10 bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-slate-900 truncate" x-text="files ? files[0].name : ''"></p>
                    <p class="text-xs text-slate-500" x-text="files ? formatSize(files[0].size) : ''"></p>
                </div>
                <button @click.stop="files = null; $refs.fileInput.value = ''" type="button" class="text-slate-400 hover:text-rose-500 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <p class="text-xs text-emerald-600 font-medium mt-3">File ready for analysis</p>
        </div>
    </div>
</div>
