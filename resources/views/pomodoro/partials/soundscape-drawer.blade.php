{{-- SOUNDSCAPE: TACTILE PILL MINI-PLAYER + POPOVER PLAYLIST --}}
<div class="fixed bottom-6 left-6 z-30 flex flex-col items-start gap-2.5 max-w-[calc(100vw-3rem)]">

    {{-- POPOVER SETTING PLAYLIST --}}
    <div x-show="activeDrawer === 'music'"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2 scale-[0.98]"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-2 scale-[0.98]"
         x-cloak
         class="w-[350px] max-w-full bg-white/95 backdrop-blur-xl rounded-3xl border border-slate-900/[0.06] shadow-[0_12px_36px_-10px_rgba(15,23,42,0.12)] p-4">

        {{-- Header --}}
        <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-900/[0.05]">
            <div>
                <p class="text-[10px] font-mono uppercase tracking-[0.16em] text-slate-400">Soundscape</p>
                <h3 class="text-sm font-medium tracking-tight text-slate-950">Ambient YouTube</h3>
            </div>
            <button type="button"
                    @click="activeDrawer = null"
                    title="Minimize"
                    class="w-7 h-7 rounded-full hover:bg-slate-900/[0.04] flex items-center justify-center text-slate-400 hover:text-slate-900 transition-all duration-300 cursor-pointer">
                <x-lucide-chevron-down class="w-4 h-4 pointer-events-none" />
            </button>
        </div>

        {{-- Notification Error Server / oEmbed --}}
        <div x-show="playlistServerError" x-cloak
             class="mb-3 px-3.5 py-2 rounded-2xl bg-rose-50/90 border border-rose-200/70 text-xs text-rose-700 leading-relaxed"
             x-text="playlistServerError">
        </div>

        {{-- Notification Error Video Unavailable --}}
        <div x-show="playlistError" x-cloak
             class="mb-3 px-3.5 py-2 rounded-2xl bg-amber-50/90 border border-amber-200/70 text-xs text-amber-800 leading-relaxed">
            Video tidak tersedia atau dilarang embed. Coba ganti link-nya.
        </div>

        @auth
            {{-- Form Add / Update --}}
            <form @submit.prevent="savePlaylist()" class="space-y-2 mb-3.5">
                <input type="text"
                       required
                       :disabled="playlistSaving"
                       x-model="playlistTitle"
                       placeholder="Stream title (e.g. Kyoto Rain)"
                       class="w-full text-xs rounded-full border border-slate-900/[0.08] bg-slate-900/[0.03] py-2 px-4 text-slate-900 placeholder:text-slate-400 !outline-none focus:!outline-none focus:bg-white focus:!border-sky-400 focus:!ring-2 focus:!ring-sky-400/25 transition-colors duration-200">

                <div class="flex items-center gap-1.5">
                    <input type="url"
                           required
                           :disabled="playlistSaving"
                           x-model="playlistUrl"
                           placeholder="https://youtube.com/watch?v=..."
                           class="flex-1 text-xs rounded-full border border-slate-900/[0.08] bg-slate-900/[0.03] py-2 px-4 text-slate-900 placeholder:text-slate-400 !outline-none focus:!outline-none focus:bg-white focus:!border-sky-400 focus:!ring-2 focus:!ring-sky-400/25 transition-colors duration-200">
                    <button type="submit"
                            :disabled="playlistSaving"
                            x-text="playlistSaving ? '...' : (editingPlaylist ? 'Save' : 'Add')"
                            class="px-4 py-2 rounded-full bg-slate-950 hover:bg-sky-600 disabled:opacity-40 text-white text-xs font-medium tracking-tight shadow-[0_1px_3px_rgba(15,23,42,0.08)] transition-all duration-200 cursor-pointer shrink-0">
                    </button>

                    <button type="button"
                            x-show="editingPlaylist"
                            x-cloak
                            title="Cancel edit"
                            @click="editingPlaylist = null; playlistTitle = ''; playlistUrl = ''; playlistServerError = ''"
                            class="w-8 h-8 rounded-full bg-slate-900/[0.04] hover:bg-slate-900/[0.08] text-slate-500 hover:text-slate-900 flex items-center justify-center transition-all duration-200 cursor-pointer shrink-0">
                        <x-lucide-x class="w-3.5 h-3.5 pointer-events-none" />
                    </button>
                </div>
            </form>

            {{-- List Playlist --}}
            <div class="p-1 rounded-2xl bg-slate-900/[0.04] border border-slate-900/[0.05] space-y-1 max-h-40 overflow-y-auto">
                <template x-for="pl in playlists" :key="pl.id">
                    <div :class="selectedPlaylistId === pl.id
                            ? 'bg-white text-slate-950 shadow-[0_1px_3px_rgba(15,23,42,0.08)]'
                            : 'text-slate-500 hover:text-slate-900'"
                         class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-xl text-xs font-medium tracking-tight transition-all duration-200">
                        <button type="button"
                                @click="selectedPlaylistId = pl.id; playlistError = false; playlistServerError = ''; isSoundscapePlaying = true"
                                class="flex-1 text-left truncate cursor-pointer"
                                x-text="pl.title">
                        </button>

                        <div class="flex items-center gap-0.5 shrink-0">
                            <button type="button"
                                    @click="toggleFavoritePlaylist(pl)"
                                    :title="pl.is_favorite ? 'Unfavorite' : 'Favorite'"
                                    :class="pl.is_favorite ? 'text-amber-500' : 'text-slate-400 hover:text-slate-900'"
                                    class="p-1.5 rounded-full hover:bg-slate-900/[0.04] transition-colors cursor-pointer">
                                <x-lucide-star class="w-3.5 h-3.5 pointer-events-none" ::class="pl.is_favorite ? 'fill-amber-400 text-amber-500' : ''" />
                            </button>

                            <button type="button"
                                    @click="editingPlaylist = { ...pl }; playlistTitle = pl.title; playlistUrl = pl.youtube_url; playlistServerError = ''"
                                    title="Edit"
                                    class="p-1.5 rounded-full text-slate-400 hover:text-slate-900 hover:bg-slate-900/[0.04] transition-colors cursor-pointer">
                                <x-lucide-pencil class="w-3.5 h-3.5 pointer-events-none" />
                            </button>

                            <button type="button"
                                    @click="deletePlaylist(pl)"
                                    title="Delete"
                                    class="p-1.5 rounded-full text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer">
                                <x-lucide-trash-2 class="w-3.5 h-3.5 pointer-events-none" />
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        @else
            <p class="text-xs text-slate-500 text-center py-3">
                <a href="{{ route('login') }}" class="text-slate-950 font-medium underline underline-offset-4">Sign in</a> to manage custom YouTube streams.
            </p>
        @endauth
    </div>

    {{-- HIDDEN BACKGROUND YOUTUBE ENGINE --}}
    <template x-if="activePlaylist">
        <iframe x-ref="ytPlayer"
                :src="(activePlaylist.embed_url.includes('?') ? activePlaylist.embed_url + '&enablejsapi=1' : activePlaylist.embed_url + '?enablejsapi=1') + (isSoundscapePlaying ? '&autoplay=1' : '')"
                @load="$el.contentWindow?.postMessage(JSON.stringify({ event: 'listening' }), '*')"
                allow="autoplay; encrypted-media"
                class="w-px h-px opacity-0 pointer-events-none fixed -left-10 -bottom-10"></iframe>
    </template>

    {{-- TACTILE PILL MINI-PLAYER --}}
    <div aria-label="Soundscape Player"
         :class="hudDark
             ? 'bg-slate-950/50 backdrop-blur-md border-white/15'
             : 'bg-white/75 backdrop-blur-md border-slate-900/[0.06]'"
         class="inline-flex items-center gap-2 p-1.5 rounded-full border select-none max-w-full transition-colors duration-300">

        {{-- Thumbnail --}}
        <div class="relative w-9 h-9 rounded-full overflow-hidden bg-white shadow-[0_1px_3px_rgba(15,23,42,0.08)] shrink-0 flex items-center justify-center ring-1 ring-slate-900/[0.06]">
            <template x-if="activePlaylist && activePlaylist.youtube_id">
                <div class="relative w-full h-full">
                    <img :src="`https://i.ytimg.com/vi/${activePlaylist.youtube_id}/mqdefault.jpg`"
                         :alt="activePlaylist.title"
                         :style="isSoundscapePlaying ? 'animation: spin 12s linear infinite;' : 'animation: spin 12s linear infinite; animation-play-state: paused;'"
                         class="w-full h-full object-cover rounded-full">
                    <span class="absolute inset-0 m-auto w-2 h-2 rounded-full bg-white/90 ring-1 ring-slate-900/15 pointer-events-none"></span>
                </div>
            </template>
            <template x-if="!activePlaylist || !activePlaylist.youtube_id">
                <x-lucide-music class="w-4 h-4 text-slate-400" />
            </template>
        </div>

        {{-- Track Name & Status + Equalizer Bars --}}
        <button type="button"
                @click="activeDrawer = (activeDrawer === 'music' ? null : 'music')"
                class="text-left px-1.5 min-w-0 max-w-[140px] cursor-pointer group">
            <p :class="hudDark ? 'text-white group-hover:text-white/80' : 'text-slate-950 group-hover:text-slate-700'"
               class="text-xs font-medium tracking-tight truncate transition-colors"
               x-text="activePlaylist ? activePlaylist.title : 'Soundscape'">
            </p>
            <div class="flex items-center gap-1.5 mt-0.5">
                <span x-show="isSoundscapePlaying && !playlistError" x-cloak class="inline-flex items-end gap-[2px] h-2.5 shrink-0">
                    <span :class="hudDark ? 'bg-sky-300' : 'bg-sky-500'" class="w-[2px] rounded-full animate-eq-1"></span>
                    <span :class="hudDark ? 'bg-sky-300' : 'bg-sky-500'" class="w-[2px] rounded-full animate-eq-2"></span>
                    <span :class="hudDark ? 'bg-sky-300' : 'bg-sky-500'" class="w-[2px] rounded-full animate-eq-3"></span>
                </span>
                <p :class="hudDark ? 'text-white/75' : 'text-slate-500'"
                   class="text-[10px] truncate transition-colors"
                   x-text="playlistError ? 'Unavailable' : (activePlaylist ? (isSoundscapePlaying ? 'Playing' : 'Paused') : 'Add stream')">
                </p>
            </div>
        </button>

        {{-- Media Controls (Prev, Next, Manage/+) --}}
        <div :class="hudDark ? 'text-white/80' : 'text-slate-500'" class="flex items-center gap-0.5 transition-colors">
            <button type="button" @click="prevPlaylist()" title="Previous"
                    :class="hudDark ? 'hover:bg-white/15 hover:text-white' : 'hover:bg-white/70 hover:text-slate-900'"
                    class="w-7 h-7 rounded-full flex items-center justify-center transition-all duration-300 cursor-pointer">
                <x-lucide-skip-back class="w-3.5 h-3.5 pointer-events-none" />
            </button>

            <button type="button" @click="nextPlaylist()" title="Next"
                    :class="hudDark ? 'hover:bg-white/15 hover:text-white' : 'hover:bg-white/70 hover:text-slate-900'"
                    class="w-7 h-7 rounded-full flex items-center justify-center transition-all duration-300 cursor-pointer">
                <x-lucide-skip-forward class="w-3.5 h-3.5 pointer-events-none" />
            </button>

            <button type="button"
                    @click="activeDrawer = (activeDrawer === 'music' ? null : 'music')"
                    title="Manage Soundscapes"
                    :class="activeDrawer === 'music'
                        ? 'bg-white text-slate-950 shadow-[0_1px_3px_rgba(15,23,42,0.08)]'
                        : (hudDark ? 'text-white/80 hover:bg-white/15 hover:text-white' : 'text-slate-500 hover:bg-white/70 hover:text-slate-900')"
                    class="w-7 h-7 rounded-full flex items-center justify-center transition-all duration-300 cursor-pointer">
                <x-lucide-plus class="w-3.5 h-3.5 pointer-events-none transition-transform duration-200" ::class="activeDrawer === 'music' ? 'rotate-45' : ''" />
            </button>
        </div>

        {{-- Main Play / Pause Button --}}
        <button type="button"
                @click="activePlaylist ? togglePlaySoundscape() : (activeDrawer = 'music')"
                :title="isSoundscapePlaying ? 'Pause' : 'Play'"
                class="w-9 h-9 rounded-full bg-white text-slate-950 hover:text-slate-700 shadow-[0_1px_3px_rgba(15,23,42,0.08)] flex items-center justify-center shrink-0 transition-all duration-300 cursor-pointer">
            <x-lucide-play x-show="!isSoundscapePlaying" class="w-3.5 h-3.5 stroke-none fill-slate-950 translate-x-[1px] pointer-events-none" />
            <x-lucide-pause x-show="isSoundscapePlaying" x-cloak class="w-3.5 h-3.5 stroke-none fill-slate-950 pointer-events-none" />
        </button>
    </div>
</div>